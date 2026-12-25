<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use App\Models\Website;
use App\Models\Workspace;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $workspace;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->workspace = Workspace::create(['name' => 'Agency']);
        $this->workspace->members()->attach($this->user, ['role' => 'owner']);
        $this->actingAs($this->user)->withSession(['workspace_id' => $this->workspace->id]);
    }

    private function client(Workspace $workspace, string $name = 'Example'): Client
    {
        return Client::create(['workspace_id' => $workspace->id, 'name' => $name, 'status' => 'active']);
    }

    /** @return array<string, mixed> */
    private function websiteData(?Client $client = null, string $url = 'https://example.test/'): array
    {
        return ['expected_workspace_id' => $this->workspace->id, 'name' => 'Example website', 'url' => $url, 'client_id' => $client?->id, 'status' => 'active', 'platform' => 'wordpress'];
    }

    public function test_owner_can_create_update_and_archive_client(): void
    {
        $data = ['expected_workspace_id' => $this->workspace->id, 'name' => 'New client', 'status' => 'active', 'email' => 'example@example.test'];
        $this->post('/modules/clients', [...$data, 'workspace_id' => 999])->assertRedirect('/modules/clients');
        $client = Client::firstOrFail();
        $this->assertSame($this->workspace->id, $client->workspace_id);
        $this->patch('/modules/clients/'.$client->id, [...$data, 'name' => 'Updated', 'status' => 'archived'])->assertRedirect('/modules/clients');
        $this->assertDatabaseHas('clients', ['id' => $client->id, 'name' => 'Updated', 'status' => 'archived']);
    }

    public function test_website_create_edit_and_normalized_duplicate_rejection(): void
    {
        $client = $this->client($this->workspace);
        $this->post('/modules/websites', $this->websiteData($client, 'https://EXAMPLE.test/'))->assertRedirect('/modules/websites');
        $site = Website::firstOrFail();
        $this->assertSame('https://example.test', $site->url);
        $this->assertSame($client->id, $site->client_id);
        $this->post('/modules/websites', $this->websiteData($client))->assertSessionHasErrors('url');
        $this->patch('/modules/websites/'.$site->id, [...$this->websiteData(), 'url' => 'https://example.test', 'status' => 'paused'])->assertRedirect('/modules/websites');
        $this->assertDatabaseHas('websites', ['id' => $site->id, 'client_id' => null, 'status' => 'paused']);
    }

    public function test_clients_and_sites_are_isolated_and_dashboard_metrics_are_real(): void
    {
        $client = $this->client($this->workspace, 'Own client');
        $other = Workspace::create(['name' => 'Other']);
        $foreign = $this->client($other, 'Foreign client');
        Website::create(['workspace_id' => $other->id, 'client_id' => $foreign->id, 'name' => 'Foreign website', 'url' => 'https://hidden.test', 'platform' => 'other']);
        $this->post('/modules/websites', $this->websiteData($client))->assertRedirect();
        $this->get('/modules/clients')->assertInertia(fn (Assert $page) => $page->component('clients')->has('records.data', 1)->where('records.data.0.name', 'Own client')->where('records.data.0.websites_count', 1));
        $this->get('/modules/websites')->assertInertia(fn (Assert $page) => $page->component('websites')->has('records.data', 1)->has('clients', 1)->where('records.data.0.client.name', 'Own client'));
        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('metrics.clients', 1)->where('metrics.websites', 1)->where('metrics.activeWebsites', 1));
    }

    public function test_foreign_records_cannot_be_updated_or_linked(): void
    {
        $other = Workspace::create(['name' => 'Other']);
        $foreign = $this->client($other);
        $site = Website::create(['workspace_id' => $other->id, 'client_id' => $foreign->id, 'name' => 'Foreign', 'url' => 'https://hidden.test', 'platform' => 'other']);
        $this->patch('/modules/clients/'.$foreign->id, ['expected_workspace_id' => $this->workspace->id, 'name' => 'Changed', 'status' => 'active'])->assertNotFound();
        $this->patch('/modules/websites/'.$site->id, $this->websiteData())->assertNotFound();
        $this->post('/modules/websites', $this->websiteData($foreign))->assertSessionHasErrors('client_id');
        $this->assertDatabaseHas('websites', ['id' => $site->id, 'name' => 'Foreign']);
    }

    public function test_read_only_roles_cannot_mutate_inventory(): void
    {
        foreach (['developer', 'viewer'] as $role) {
            $this->workspace->members()->updateExistingPivot($this->user->id, ['role' => $role]);
            $this->get('/modules/clients')->assertInertia(fn (Assert $page) => $page->where('canManage', false));
            $this->post('/modules/clients', ['expected_workspace_id' => $this->workspace->id, 'name' => 'Denied', 'status' => 'active'])->assertForbidden();
            $this->post('/modules/websites', $this->websiteData())->assertForbidden();
        }
    }

    public function test_stale_workspace_form_is_rejected(): void
    {
        $other = Workspace::create(['name' => 'Other']);
        $this->post('/modules/clients', ['expected_workspace_id' => $other->id, 'name' => 'Denied', 'status' => 'active'])->assertStatus(409);
        $this->assertDatabaseCount('clients', 0);
    }

    public function test_unsafe_or_non_http_urls_are_rejected_and_demo_flag_cannot_be_set(): void
    {
        foreach (['ftp://example.test', 'https://user:pass@example.test', 'https://example.test/#fragment', 'https://example.test/?token=test', 'https://example.test:3000'] as $url) {
            $this->post('/modules/websites', $this->websiteData(null, $url))->assertSessionHasErrors('url');
        }
        $this->post('/modules/websites', [...$this->websiteData(), 'is_demo' => true])->assertRedirect();
        $this->assertFalse(Website::firstOrFail()->is_demo);
    }

    public function test_filters_and_archived_records(): void
    {
        $this->client($this->workspace, 'Alpha');
        $beta = $this->client($this->workspace, 'Beta');
        $beta->update(['status' => 'archived']);
        $this->get('/modules/clients?q=Alpha&status=active')->assertInertia(fn (Assert $page) => $page->where('records.total', 1)->where('records.data.0.name', 'Alpha'));
        $this->get('/modules/clients?status=archived')->assertInertia(fn (Assert $page) => $page->where('records.total', 1)->where('records.data.0.name', 'Beta'));
    }

    public function test_website_filters_and_workspace_scoped_url_uniqueness(): void
    {
        $own = $this->client($this->workspace, 'Alpha');
        $other = Workspace::create(['name' => 'Other']);
        Website::create(['workspace_id' => $other->id, 'name' => 'Other website', 'url' => 'https://example.test', 'platform' => 'wordpress']);
        $this->post('/modules/websites', $this->websiteData($own))->assertRedirect();
        $this->post('/modules/websites', [...$this->websiteData(null, 'https://paused.test'), 'name' => 'Paused', 'status' => 'paused'])->assertRedirect();
        $this->get('/modules/websites?client_id='.$own->id)->assertInertia(fn (Assert $page) => $page->where('records.total', 1)->where('records.data.0.client_id', $own->id));
        $this->get('/modules/websites?q=Paused&status=paused')->assertInertia(fn (Assert $page) => $page->where('records.total', 1)->where('records.data.0.name', 'Paused'));
    }

    public function test_inventory_paginates_and_administrator_can_manage(): void
    {
        $this->workspace->members()->updateExistingPivot($this->user->id, ['role' => 'administrator']);
        foreach (range(1, 16) as $i) {
            $this->client($this->workspace, 'Client '.$i);
        }
        $this->get('/modules/clients')->assertInertia(fn (Assert $page) => $page->where('records.total', 16)->has('records.data', 15)->where('canManage', true));
        $this->get('/modules/clients?page=2')->assertInertia(fn (Assert $page) => $page->has('records.data', 1));
        $this->post('/modules/clients', ['expected_workspace_id' => $this->workspace->id, 'name' => 'Admin created', 'status' => 'active'])->assertRedirect();
    }

    public function test_database_rejects_cross_workspace_client_reference(): void
    {
        $other = Workspace::create(['name' => 'Other']);
        $foreign = $this->client($other);
        $this->expectException(QueryException::class);
        Website::create(['workspace_id' => $this->workspace->id, 'client_id' => $foreign->id, 'name' => 'Invalid', 'url' => 'https://invalid.test', 'platform' => 'other']);
    }

    public function test_demo_is_isolated_and_refuses_duplicate_creation(): void
    {
        $this->artisan('site-manager:demo', ['userId' => $this->user->id])->assertSuccessful();
        $demo = Workspace::where('name', 'JH Site Manager Demo')->firstOrFail();
        $this->assertNotSame($this->workspace->id, $demo->id);
        $this->assertDatabaseCount('clients', 5);
        $this->assertDatabaseCount('websites', 8);
        $this->assertSame(8, Website::where('workspace_id', $demo->id)->where('is_demo', true)->count());
        $this->assertSame(0, Website::where('workspace_id', $this->workspace->id)->count());
        $this->artisan('site-manager:demo', ['userId' => $this->user->id])->assertFailed();
    }
}
