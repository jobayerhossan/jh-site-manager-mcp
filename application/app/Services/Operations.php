<?php

namespace App\Services;

use App\Models\MaintenanceRecord;
use App\Models\MaintenanceReport;
use App\Models\Website;
use App\Models\WebsiteCheck;
use App\Models\WebsiteIncident;
use App\Models\WordpressConnection;
use App\Models\WorkspaceAudit;
use Illuminate\Support\Facades\DB;

class Operations
{
    /** @return array<string,mixed> */
    public function snapshot(int $workspaceId): array
    {
        return ['generated_at' => now()->toIso8601String(), 'websites' => Website::query()->where('workspace_id', $workspaceId)->count(), 'active_websites' => Website::query()->where('workspace_id', $workspaceId)->where('status', 'active')->count(), 'observations_30d' => WebsiteCheck::query()->where('workspace_id', $workspaceId)->where('checked_at', '>=', now()->subDays(30))->selectRaw('outcome, COUNT(*) as total')->groupBy('outcome')->pluck('total', 'outcome')->all(), 'open_incidents' => WebsiteIncident::query()->where('workspace_id', $workspaceId)->whereNull('closed_at')->count(), 'fresh_wordpress_snapshots' => WordpressConnection::query()->where('workspace_id', $workspaceId)->where('synced_at', '>=', now()->subDay())->count(), 'open_tasks' => MaintenanceRecord::query()->where('workspace_id', $workspaceId)->where('kind', 'tasks')->where('status', 'open')->count(), 'overdue_renewals' => MaintenanceRecord::query()->where('workspace_id', $workspaceId)->where('kind', 'renewals')->where('due_on', '<', now()->toDateString())->where('status', 'open')->count(), 'reported_backups' => MaintenanceRecord::query()->where('workspace_id', $workspaceId)->where('kind', 'backups')->count(), 'qualification' => 'Monitoring is sampled; WordPress inventory and backups are reported, not independently verified. Missing or stale data is not a clean bill of health.'];
    }

    /** @param array<string,mixed> $data */
    public function create(int $workspaceId, int $userId, string $kind, array $data): MaintenanceRecord
    {
        return DB::transaction(function () use ($workspaceId, $userId, $kind, $data) {
            Website::query()->where('workspace_id', $workspaceId)->findOrFail($data['website_id']);
            $record = MaintenanceRecord::create(['workspace_id' => $workspaceId, 'website_id' => $data['website_id'], 'kind' => $kind, 'title' => $data['title'], 'notes' => $data['notes'] ?? null, 'status' => $kind === 'backups' ? 'reported' : 'open', 'due_on' => $data['due_on'] ?? null, 'reported_at' => $kind === 'backups' ? now() : null]);
            WorkspaceAudit::record($workspaceId, $userId, 'maintenance.'.$kind.'.create', $record->id);

            return $record;
        }, 3);
    }

    public function report(int $workspaceId, int $userId): MaintenanceReport
    {
        return DB::transaction(function () use ($workspaceId, $userId) {
            $r = MaintenanceReport::create(['workspace_id' => $workspaceId, 'created_by' => $userId, 'snapshot' => $this->snapshot($workspaceId)]);
            WorkspaceAudit::record($workspaceId, $userId, 'report.create', (int) $r->id);

            return $r;
        }, 3);
    }
}
