<?php

namespace App\Http\Controllers;

use App\Models\AiApproval;
use App\Models\AiGrant;
use App\Models\MaintenanceRecord;
use App\Models\Website;
use App\Models\Workspace;
use App\Models\WorkspaceAudit;
use App\Services\AiAccess;
use App\Services\WorkspaceContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Passport\ClientRepository;

class AiConnectionController extends Controller
{
    private function workspace(Request $r, WorkspaceContext $context, bool $write = false): Workspace
    {
        $w = $context->current($r);
        abort_if($w === null, 403);
        Gate::authorize($write ? 'manage' : 'view', $w);
        if ($write) {
            abort_unless(app()->environment('local', 'testing') && config('site-manager.local_mcp'), 404);
            $d = $r->validate(['expected_workspace_id' => 'required|integer']);
            abort_unless((int) $d['expected_workspace_id'] === $w->id, 409);
        }

        return $w;
    }

    public function index(Request $r, WorkspaceContext $context): Response
    {
        $w = $this->workspace($r, $context);

        return Inertia::render('ai-connections', ['workspaceId' => $w->id, 'canManage' => Gate::allows('manage', $w), 'enabled' => app()->environment('local', 'testing') && config('site-manager.local_mcp'), 'userId' => $r->user()->id, 'sites' => Website::query()->where('workspace_id', $w->id)->where('status', 'active')->get(['id', 'name']), 'grants' => AiGrant::query()->where('workspace_id', $w->id)->latest()->limit(100)->get(), 'tasks' => MaintenanceRecord::query()->where('workspace_id', $w->id)->where('kind', 'tasks')->where('status', 'open')->limit(100)->get(['id', 'website_id', 'title']), 'approvals' => AiApproval::query()->whereIn('ai_grant_id', AiGrant::query()->where('workspace_id', $w->id)->where('user_id', $r->user()->id)->select('id'))->whereNull('consumed_at')->where('expires_at', '>', now())->limit(100)->get(), 'newGrant' => $r->session()->pull('ai_new_grant')]);
    }

    public function create(Request $r, WorkspaceContext $context, ClientRepository $clients): RedirectResponse
    {
        $w = $this->workspace($r, $context, true);
        $d = $r->validate(['name' => 'required|string|max:100', 'website_id' => 'required|integer', 'can_write' => 'required|boolean', 'mode' => 'required|in:local,oauth', 'redirect_uri' => 'required_if:mode,oauth|nullable|string|max:500', 'authorized' => 'accepted']);
        Website::query()->where('workspace_id', $w->id)->where('status', 'active')->findOrFail($d['website_id']);
        $token = null;
        $clientId = null;
        DB::transaction(function () use ($r, $w, $d, $clients, &$token, &$clientId) {
            if ($d['mode'] === 'oauth') {
                $uri = $d['redirect_uri'];
                $parts = parse_url($uri);
                abort_unless(is_array($parts) && in_array($parts['host'] ?? '', ['127.0.0.1', 'localhost'], true) && ($parts['scheme'] ?? null) === 'http' && ! isset($parts['user']) && ! isset($parts['pass']) && ! isset($parts['fragment']), 422);
                $client = $clients->createAuthorizationCodeGrantClient($d['name'], [$uri], false, $r->user());
                $clientId = (string) $client->getKey();
            } else {
                $token = bin2hex(random_bytes(32));
            }
            $g = AiGrant::create(['workspace_id' => $w->id, 'website_id' => $d['website_id'], 'user_id' => $r->user()->id, 'name' => $d['name'], 'token_hash' => $token === null ? null : hash('sha256', $token), 'oauth_client_id' => $clientId, 'can_write' => $d['can_write'], 'expires_at' => now()->addHours(8)]);
            WorkspaceAudit::record($w->id, $r->user()->id, 'mcp.grant.create', $g->id);
        }, 3);
        $r->session()->flash('ai_new_grant', ['token' => $token, 'clientId' => $clientId]);

        return redirect('/modules/mcp-connections');
    }

    public function revoke(Request $r, WorkspaceContext $context, int $grant): RedirectResponse
    {
        $w = $this->workspace($r, $context, true);
        DB::transaction(function () use ($w, $r, $grant) {
            $g = AiGrant::query()->where('workspace_id', $w->id)->lockForUpdate()->findOrFail($grant);
            $g->update(['revoked_at' => now()]);
            WorkspaceAudit::record($w->id, $r->user()->id, 'mcp.grant.revoke', $g->id);
        }, 3);

        return redirect('/modules/mcp-connections');
    }

    public function approve(Request $r, WorkspaceContext $context, AiAccess $access, int $grant): RedirectResponse
    {
        $w = $this->workspace($r, $context, true);
        $d = $r->validate(['task_id' => 'required|integer', 'authorized' => 'accepted']);
        DB::transaction(function () use ($w, $r, $grant, $d, $access) {
            $g = AiGrant::query()->where('workspace_id', $w->id)->where('user_id', $r->user()->id)->lockForUpdate()->findOrFail($grant);
            $access->validate($g, true);
            $task = MaintenanceRecord::query()->where('workspace_id', $w->id)->where('website_id', $g->website_id)->where('kind', 'tasks')->where('status', 'open')->findOrFail((int) $d['task_id']);
            $a = AiApproval::create(['ai_grant_id' => $g->id, 'maintenance_record_id' => $task->id, 'approved_by' => $r->user()->id, 'operation' => 'complete_task', 'arguments_hash' => AiAccess::argumentHash($task->id), 'expires_at' => now()->addMinutes(5)]);
            WorkspaceAudit::record($w->id, $r->user()->id, 'mcp.approval.create', $a->id);
        }, 3);

        return redirect('/modules/mcp-connections');
    }

    public function playground(Request $r, WorkspaceContext $context, AiAccess $access): JsonResponse
    {
        $w = $this->workspace($r, $context, true);
        $d = $r->validate(['grant_id' => 'required|integer', 'tool' => 'required|in:overview,tasks,complete', 'task_id' => 'required_if:tool,complete|nullable|integer', 'approval_id' => 'required_if:tool,complete|nullable|integer']);
        $g = AiGrant::query()->where('workspace_id', $w->id)->where('user_id', $r->user()->id)->findOrFail((int) $d['grant_id']);
        $access->validate($g);
        if ($d['tool'] === 'complete') {
            $access->complete($g, (int) $d['task_id'], (int) $d['approval_id']);

            return response()->json(['completed' => true]);
        }

        return response()->json($d['tool'] === 'overview' ? $access->overview($g) : $access->tasks($g));
    }
}
