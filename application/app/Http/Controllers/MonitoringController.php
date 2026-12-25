<?php

namespace App\Http\Controllers;

use App\Models\WebsiteCheck;
use App\Models\WebsiteIncident;
use App\Models\WebsiteMonitor;
use App\Models\Workspace;
use App\Services\Monitoring\MonitoringState;
use App\Services\Monitoring\PublicTargetResolver;
use App\Services\Monitoring\UnsafeTarget;
use App\Services\WorkspaceContext;
use App\Services\WorkspaceInventory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MonitoringController extends Controller
{
    public function __construct(private WorkspaceContext $context, private WorkspaceInventory $inventory) {}

    private function workspace(Request $request, bool $write = false): Workspace
    {
        $workspace = $this->context->current($request);
        abort_if($workspace === null, 403);
        Gate::authorize($write ? 'manage' : 'view', $workspace);
        if ($write) {
            $data = $request->validate(['expected_workspace_id' => 'required|integer|min:1']);
            abort_unless((int) $data['expected_workspace_id'] === $workspace->id, 409);
        }

        return $workspace;
    }

    public function index(Request $request): Response
    {
        $workspace = $this->workspace($request);
        $records = $this->inventory->websites($workspace)->with(['monitor', 'latestCheck'])->orderBy('name')->orderBy('id')->paginate(15);

        return Inertia::render('monitoring/index', [
            'records' => $records,
            'workspaceId' => $workspace->id,
            'canManage' => Gate::allows('manage', $workspace),
            'enabledCount' => WebsiteMonitor::query()->where('workspace_id', $workspace->id)->where('enabled', true)->count(),
            'openIncidents' => WebsiteIncident::query()->where('workspace_id', $workspace->id)->whereNull('closed_at')->count(),
        ]);
    }

    public function show(Request $request, int $website): Response
    {
        $workspace = $this->workspace($request);
        $site = $this->inventory->websites($workspace)->with(['monitor', 'latestCheck'])->findOrFail($website);
        $checks = WebsiteCheck::query()->where('workspace_id', $workspace->id)->where('website_id', $site->id);
        $since = now()->subDays(30);
        $currentChecks = (clone $checks)->where('target_url', $site->url);
        $up = (clone $currentChecks)->where('checked_at', '>=', $since)->where('outcome', 'up')->count();
        $down = (clone $currentChecks)->where('checked_at', '>=', $since)->where('outcome', 'down')->count();
        $unknown = (clone $currentChecks)->where('checked_at', '>=', $since)->where('outcome', 'unknown')->count();

        return Inertia::render('monitoring/show', [
            'website' => $site,
            'checks' => $checks->orderByDesc('checked_at')->orderByDesc('id')->paginate(30),
            'incidents' => WebsiteIncident::query()->where('workspace_id', $workspace->id)->where('website_id', $site->id)->orderByDesc('started_at')->limit(20)->get(),
            'summary' => ['up' => $up, 'down' => $down, 'unknown' => $unknown, 'availability' => $up + $down > 0 ? round(100 * $up / ($up + $down), 2) : null],
        ]);
    }

    public function configure(Request $request, int $website, PublicTargetResolver $resolver): RedirectResponse
    {
        $workspace = $this->workspace($request, true);
        $data = $request->validate(['enabled' => 'required|boolean', 'authorized' => 'nullable|boolean']);
        DB::transaction(function () use ($request, $website, $workspace, $data, $resolver) {
            $site = $this->inventory->websites($workspace)->lockForUpdate()->findOrFail($website);
            if (! $data['enabled']) {
                MonitoringState::disable($site);

                return;
            }
            if (! $request->boolean('authorized')) {
                throw ValidationException::withMessages(['authorized' => 'Confirm that this public website is authorized for monitoring.']);
            }
            if ($site->is_demo || $site->status !== 'active') {
                throw ValidationException::withMessages(['enabled' => 'Only active non-demo websites may be monitored.']);
            }
            try {
                $resolver->parse($site->url);
            } catch (UnsafeTarget) {
                throw ValidationException::withMessages(['enabled' => 'This URL is not eligible for public monitoring.']);
            }
            $existing = $site->monitor;
            if ($existing !== null && $existing->enabled && $existing->approved_url === $site->url) {
                return;
            }
            $last = $site->latestCheck;
            $next = $last !== null && $last->checked_at->copy()->addMinutes(5)->isFuture() ? $last->checked_at->copy()->addMinutes(5) : now();
            WebsiteMonitor::updateOrCreate(['website_id' => $site->id], [
                'workspace_id' => $workspace->id,
                'enabled' => true,
                'approved_url' => $site->url,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'next_check_at' => $next,
                'lease_token' => null,
                'lease_until' => null,
            ]);
        }, 3);

        return to_route('monitoring.index');
    }
}
