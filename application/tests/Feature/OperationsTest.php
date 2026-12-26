<?php

namespace Tests\Feature;

use App\Models\MaintenanceRecord;
use App\Models\MaintenanceReport;
use App\Models\User;
use App\Models\Website;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_records_reports_and_audit_are_scoped(): void
    {
        $u = User::factory()->create();
        $w = Workspace::create(['name' => 'Agency']);
        $w->members()->attach($u, ['role' => 'owner']);
        $other = Workspace::create(['name' => 'Other']);
        $site = Website::create(['workspace_id' => $w->id, 'name' => 'Site', 'url' => 'https://example.test', 'platform' => 'wordpress', 'status' => 'active']);
        $foreign = Website::create(['workspace_id' => $other->id, 'name' => 'Other', 'url' => 'https://other.test', 'platform' => 'wordpress', 'status' => 'active']);
        $this->actingAs($u)->withSession(['workspace_id' => $w->id]);
        $d = ['expected_workspace_id' => $w->id, 'website_id' => $site->id, 'title' => 'Check backup'];
        $this->post('/modules/tasks', [...$d, 'website_id' => $foreign->id])->assertNotFound();
        $this->post('/modules/tasks', $d)->assertRedirect('/modules/tasks');
        $record = MaintenanceRecord::firstOrFail();
        $this->patch('/modules/tasks/'.$record->id, ['expected_workspace_id' => $w->id])->assertRedirect();
        $this->patch('/modules/tasks/'.$record->id, ['expected_workspace_id' => $w->id])->assertRedirect();
        $this->assertDatabaseCount('workspace_audits', 2);
        $this->post('/modules/backups', $d)->assertRedirect();
        $this->post('/modules/renewals', [...$d, 'due_on' => '2020-01-01'])->assertRedirect();
        $this->post('/modules/reports', ['expected_workspace_id' => $w->id])->assertRedirect();
        $report = MaintenanceReport::firstOrFail();
        $pdf = $this->get('/modules/reports/'.$report->id.'/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertSame(1, $report->snapshot['websites']);
        $this->assertSame(1, $report->snapshot['overdue_renewals']);
        $this->assertSame(1, $report->snapshot['reported_backups']);
        $w->members()->updateExistingPivot($u, ['role' => 'viewer']);
        $this->post('/modules/tasks', $d)->assertForbidden();
        $this->get('/modules/reports')->assertOk();
    }
}
