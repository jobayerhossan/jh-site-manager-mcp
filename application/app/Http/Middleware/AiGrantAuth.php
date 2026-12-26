<?php

namespace App\Http\Middleware;

use App\Models\AiGrant;
use App\Models\User;
use App\Services\AiAccess;
use App\Services\McpRuntime;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\AccessToken;
use Symfony\Component\HttpFoundation\Response;

class AiGrantAuth
{
    public function handle(Request $r, Closure $next): Response
    {
        abort_unless(McpRuntime::enabled(), 404);
        if (McpRuntime::remote()) {
            abort_unless($r->isSecure() && $r->getSchemeAndHttpHost() === McpRuntime::origin(), 403);
        } else {
            abort_unless(in_array($r->getHost(), ['localhost', '127.0.0.1', '[::1]'], true) && in_array($r->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true), 403);
        }
        abort_unless($r->headers->get('Origin') === null, 403);
        abort_if(strlen($r->getContent()) > 65536, 413);
        $token = $r->bearerToken();
        abort_unless(is_string($token) && strlen($token) <= 8192, 401);
        if (McpRuntime::local() && preg_match('/^[a-f0-9]{64}$/D', $token) === 1) {
            $g = AiGrant::query()->where('token_hash', hash('sha256', $token))->first();
        } else {
            $u = auth('api')->user();
            $at = $u instanceof User ? $u->currentAccessToken() : null;
            abort_unless($u instanceof User && $at instanceof AccessToken && $u->tokenCan('mcp:use'), 401);
            $g = AiGrant::query()->where('oauth_client_id', $at->oauth_client_id)->where('user_id', $u->id)->first();
        }
        abort_unless($g !== null, 401);
        if (McpRuntime::remote()) {
            abort_unless(isset($at) && $g->resource === McpRuntime::resource() && DB::table('mcp_token_resources')->where('token_id', $at->oauth_access_token_id)->where('ai_grant_id', $g->id)->where('resource', McpRuntime::resource())->exists(), 401);
        }
        app(AiAccess::class)->validate($g);
        $r->attributes->set('ai_grant_id', $g->id);

        return $next($r);
    }
}
