<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteCheck;
use App\Models\WebsiteIncident;
use App\Models\WebsiteMonitor;
use App\Models\Workspace;
use App\Services\Monitoring\MonitorScheduler;
use App\Services\Monitoring\ProbeResult;
use App\Services\Monitoring\WebsiteProbe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MonitoringTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $workspace;

    private User $user;

    private Website $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->workspace = Workspace::create(['name' => 'Agency']);
        $this->workspace->members()->attach($this->user, ['role' => 'owner']);
        $this->actingAs($this->user)->withSession(['workspace_id' => $this->workspace->id]);
        $this->site = Website::create(['workspace_id' => $this->workspace->id, 'name' => 'Authorized example', 'url' => 'https://public.com', 'platform' => 'wordpress', 'status' => 'active']);
    }

    private function enable(): void
    {
        $this->patch('/modules/uptime/'.$this->site->id, ['expected_workspace_id' => $this->workspace->id, 'enabled' => true, 'authorized' => true])->assertRedirect('/modules/uptime');
    }

    public function test_monitoring_requires_explicit_consent_and_eligible_site(): void
    {
        $this->patch('/modules/uptime/'.$this->site->id, ['expected_workspace_id' => $this->workspace->id, 'enabled' => true])->assertSessionHasErrors('authorized');
        $this->assertDatabaseCount('website_monitors', 0);
        $this->site->update(['is_demo' => true]);
        $this->patch('/modules/uptime/'.$this->site->id, ['expected_workspace_id' => $this->workspace->id, 'enabled' => true, 'authorized' => true])->assertSessionHasErrors('enabled');
        $this->site->update(['is_demo' => false, 'url' => 'http://127.0.0.1']);
        $this->patch('/modules/uptime/'.$this->site->id, ['expected_workspace_id' => $this->workspace->id, 'enabled' => true, 'authorized' => true])->assertSessionHasErrors('enabled');
        $this->assertDatabaseCount('website_monitors', 0);
    }

    public function test_monitor_access_and_secrets_are_workspace_scoped(): void
    {
        $other = Workspace::create(['name' => 'Other']);
        $foreign = Website::create(['workspace_id' => $other->id, 'name' => 'Other', 'url' => 'https://other.com', 'platform' => 'other']);
        $this->enable();
        $this->get('/modules/uptime')->assertInertia(fn (Assert $page) => $page->component('monitoring/index')->where('records.total', 1)->where('enabledCount', 1)->missing('records.data.0.monitor.lease_token'));
        $this->get('/modules/uptime/'.$foreign->id)->assertNotFound();
        $this->patch('/modules/uptime/'.$foreign->id, ['expected_workspace_id' => $this->workspace->id, 'enabled' => true, 'authorized' => true])->assertNotFound();
        $this->workspace->members()->updateExistingPivot($this->user->id, ['role' => 'viewer']);
        $this->get('/modules/uptime')->assertInertia(fn (Assert $page) => $page->where('canManage', false));
        $this->patch('/modules/uptime/'.$this->site->id, ['expected_workspace_id' => $this->workspace->id, 'enabled' => false])->assertForbidden();
    }

    public function test_scheduler_records_down_unknown_and_recovery_without_duplicate_incidents(): void
    {
        $this->enable();
        $probe = $this->mock(WebsiteProbe::class);
        $probe->shouldReceive('check')->with('https://public.com')->times(4)->andReturn(new ProbeResult('down', 500, 80, reason: 'http_error'), new ProbeResult('down', 503, 90, reason: 'http_error'), new ProbeResult('unknown', 403, 30, reason: 'unconfirmed_http_status'), new ProbeResult('up', 200, 50, '2027-01-01 00:00:00'));
        $runner = app(MonitorScheduler::class);
        $this->assertTrue($runner->runOne());
        $this->assertFalse($runner->runOne());
        $this->travel(5)->minutes();
        $this->assertTrue($runner->runOne());
        $this->assertDatabaseCount('website_incidents', 1);
        $this->travel(5)->minutes();
        $this->assertTrue($runner->runOne());
        $this->assertNull(WebsiteIncident::firstOrFail()->resolved_at);
        $this->travel(5)->minutes();
        $this->assertTrue($runner->runOne());
        $this->assertNotNull(WebsiteIncident::firstOrFail()->resolved_at);
        $this->assertDatabaseCount('website_checks', 4);
        $this->get('/modules/uptime/'.$this->site->id)->assertInertia(fn (Assert $page) => $page->component('monitoring/show')->where('summary.up', 1)->where('summary.down', 2)->where('summary.unknown', 1)->where('summary.availability', 33.33));
    }

    public function test_leases_prevent_overlap_and_stale_results_are_discarded(): void
    {
        $this->enable();
        $runner = app(MonitorScheduler::class);
        $claim = $runner->claim();
        $this->assertNotNull($claim);
        $this->assertNull($runner->claim());
        $this->travel(91)->seconds();
        $newClaim = $runner->claim();
        $this->assertNotNull($newClaim);
        $this->assertNotSame($claim->lease_token, $newClaim->lease_token);
        $this->assertFalse($runner->record($claim, new ProbeResult('up', 200, 10)));
        $this->assertTrue($runner->record($newClaim, new ProbeResult('up', 200, 10)));
        $this->assertDatabaseCount('website_checks', 1);
    }

    public function test_url_change_disables_monitor_and_closes_incident_without_claiming_recovery(): void
    {
        $this->enable();
        $runner = app(MonitorScheduler::class);
        $claim = $runner->claim();
        $this->assertNotNull($claim);
        $this->assertTrue($runner->record($claim, new ProbeResult('down', 503, 10)));
        $this->travel(5)->minutes();
        $pending = $runner->claim();
        $this->assertNotNull($pending);
        $this->patch('/modules/websites/'.$this->site->id, ['expected_workspace_id' => $this->workspace->id, 'name' => 'Changed', 'url' => 'https://other.com', 'platform' => 'wordpress', 'status' => 'active'])->assertRedirect();
        $this->assertFalse(WebsiteMonitor::firstOrFail()->enabled);
        $incident = WebsiteIncident::firstOrFail();
        $this->assertNull($incident->resolved_at);
        $this->assertNotNull($incident->closed_at);
        $this->assertFalse($runner->record($pending, new ProbeResult('up', 200, 10)));
        $this->get('/modules/uptime/'.$this->site->id)->assertInertia(fn (Assert $page) => $page->where('summary.down', 0)->where('summary.availability', null));
    }

    public function test_disabled_paused_and_demo_sites_are_not_claimed(): void
    {
        $this->enable();
        $probe = $this->mock(WebsiteProbe::class);
        $probe->shouldNotReceive('check');
        $runner = app(MonitorScheduler::class);
        $this->site->update(['status' => 'paused']);
        $this->assertFalse($runner->runOne());
        $this->site->update(['status' => 'active', 'is_demo' => true]);
        $this->assertFalse($runner->runOne());
        $this->site->update(['is_demo' => false]);
        $this->patch('/modules/uptime/'.$this->site->id, ['expected_workspace_id' => $this->workspace->id, 'enabled' => false])->assertRedirect();
        $this->assertFalse($runner->runOne());
    }

    public function test_retention_is_bounded_and_does_not_delete_open_incidents(): void
    {
        WebsiteCheck::create(['workspace_id' => $this->workspace->id, 'website_id' => $this->site->id, 'target_url' => $this->site->url, 'checked_at' => now()->subDays(91), 'outcome' => 'down']);
        WebsiteCheck::create(['workspace_id' => $this->workspace->id, 'website_id' => $this->site->id, 'target_url' => $this->site->url, 'checked_at' => now(), 'outcome' => 'unknown']);
        WebsiteIncident::create(['workspace_id' => $this->workspace->id, 'website_id' => $this->site->id, 'target_url' => $this->site->url, 'started_at' => now()->subDays(200)]);
        app(MonitorScheduler::class)->prune();
        $this->assertDatabaseCount('website_checks', 1);
        $this->assertDatabaseCount('website_incidents', 1);
    }
}
