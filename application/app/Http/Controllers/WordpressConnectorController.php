<?php

namespace App\Http\Controllers;

use App\Models\Website;
use App\Models\WordpressConnection;
use App\Services\WorkspaceContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WordpressConnectorController extends Controller
{
    public function index(Request $r, WorkspaceContext $context): Response
    {
        $w = $context->current($r);
        abort_if($w === null, 403);
        Gate::authorize('view', $w);

        return Inertia::render('wordpress-connections', ['workspaceId' => $w->id, 'canManage' => Gate::allows('manage', $w), 'sites' => Website::query()->where('workspace_id', $w->id)->whereIn('platform', ['wordpress', 'woocommerce'])->orderBy('name')->get(['id', 'name', 'url', 'status', 'is_demo']), 'connections' => WordpressConnection::query()->where('workspace_id', $w->id)->get(['website_id', 'synced_at', 'snapshot', 'token_expires_at', 'pair_expires_at']), 'pairCode' => Gate::allows('manage', $w) ? $r->session()->pull('wordpress_pair_code') : null]);
    }

    public function configure(Request $r, WorkspaceContext $context, int $website): RedirectResponse
    {
        $w = $context->current($r);
        abort_if($w === null, 403);
        Gate::authorize('manage', $w);
        $d = $r->validate(['expected_workspace_id' => 'required|integer', 'action' => 'required|in:pair,revoke', 'authorized' => 'required_if:action,pair|accepted_if:action,pair']);
        abort_unless((int) $d['expected_workspace_id'] === $w->id, 409);
        DB::transaction(function () use ($r, $w, $website, $d) {
            $s = Website::query()->where('workspace_id', $w->id)->lockForUpdate()->findOrFail($website);
            if ($d['action'] === 'revoke') {
                WordpressConnection::query()->where('website_id', $s->id)->delete();

                return;
            }
            abort_unless(! $s->is_demo && $s->status === 'active' && in_array($s->platform, ['wordpress', 'woocommerce'], true) && str_starts_with($s->url, 'https://'), 422);
            $code = bin2hex(random_bytes(32));
            WordpressConnection::updateOrCreate(['website_id' => $s->id], ['workspace_id' => $w->id, 'approved_url' => $s->url, 'pair_hash' => hash('sha256', $code), 'pair_expires_at' => now()->addMinutes(10), 'token_hash' => null, 'token_expires_at' => null, 'sequence' => 0, 'snapshot' => null, 'synced_at' => null]);
            $r->session()->flash('wordpress_pair_code', ['websiteId' => $s->id, 'code' => $code]);
        }, 3);

        return to_route('wordpress.connections');
    }

    private function eligible(WordpressConnection $c, string $url): bool
    {
        $s = Website::query()->where('workspace_id', $c->workspace_id)->whereKey($c->website_id)->first();

        return $s !== null && ! $s->is_demo && $s->status === 'active' && in_array($s->platform, ['wordpress', 'woocommerce'], true) && $s->url === $c->approved_url && rtrim($url, '/') === $c->approved_url;
    }

    public function pair(Request $r): JsonResponse
    {
        abort_unless(app()->environment('local', 'testing') || $r->isSecure(), 403);
        abort_if(strlen($r->getContent()) > 4096, 413);
        $d = $r->validate(['code' => 'required|string|size:64|regex:/^[a-f0-9]+$/', 'site_url' => 'required|string|max:512']);

        return DB::transaction(function () use ($d) {
            $c = WordpressConnection::query()->where('pair_hash', hash('sha256', $d['code']))->lockForUpdate()->first();
            abort_unless($c !== null && $c->pair_expires_at !== null && $c->pair_expires_at->isFuture() && $this->eligible($c, $d['site_url']), 401);
            $token = bin2hex(random_bytes(32));
            $c->update(['pair_hash' => null, 'pair_expires_at' => null, 'token_hash' => hash('sha256', $token), 'token_expires_at' => now()->addDays(90), 'sequence' => 0]);

            return response()->json(['token' => $token, 'expires_at' => $c->token_expires_at])->header('Cache-Control', 'no-store');
        }, 3);
    }

    public function sync(Request $r): JsonResponse
    {
        abort_unless(app()->environment('local', 'testing') || $r->isSecure(), 403);
        abort_if(strlen($r->getContent()) > 262144, 413);
        $token = $r->bearerToken();
        abort_unless(is_string($token) && preg_match('/^[a-f0-9]{64}$/D', $token) === 1, 401);
        $d = $r->validate(['site_url' => 'required|string|max:512', 'sequence' => 'required|integer|min:1|max:2147483647', 'snapshot' => 'required|array:wordpress,php,plugins,themes,core_update,https', 'snapshot.wordpress' => 'required|string|max:40', 'snapshot.php' => 'required|string|max:40', 'snapshot.https' => 'required|boolean', 'snapshot.core_update' => 'nullable|string|max:40', 'snapshot.plugins' => 'present|array|max:200', 'snapshot.plugins.*' => 'array:name,version,active,update', 'snapshot.plugins.*.name' => 'required|string|max:200', 'snapshot.plugins.*.version' => 'required|string|max:40', 'snapshot.plugins.*.active' => 'required|boolean', 'snapshot.plugins.*.update' => 'nullable|string|max:40', 'snapshot.themes' => 'present|array|max:100', 'snapshot.themes.*' => 'array:name,version,active,update', 'snapshot.themes.*.name' => 'required|string|max:200', 'snapshot.themes.*.version' => 'required|string|max:40', 'snapshot.themes.*.active' => 'required|boolean', 'snapshot.themes.*.update' => 'nullable|string|max:40']);

        return DB::transaction(function () use ($d, $token) {
            $c = WordpressConnection::query()->where('token_hash', hash('sha256', $token))->lockForUpdate()->first();
            abort_unless($c !== null && $c->token_expires_at !== null && $c->token_expires_at->isFuture() && $this->eligible($c, $d['site_url']), 401);
            abort_unless((int) $d['sequence'] > $c->sequence, 409);
            $c->update(['sequence' => (int) $d['sequence'], 'snapshot' => $d['snapshot'], 'synced_at' => now()]);

            return response()->json(['accepted' => true, 'sequence' => $c->sequence]);
        }, 3);
    }
}
