<?php

namespace App\Http\Middleware;

use App\Models\AiGrant;
use App\Services\AiAccess;
use App\Services\McpRuntime;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class McpOAuthPolicy
{
    public function handle(Request $r, Closure $next): Response
    {
        abort_unless(McpRuntime::enabled(), 404);
        if (! McpRuntime::remote()) {
            return $next($r);
        }
        abort_unless($r->isSecure() && $r->getSchemeAndHttpHost() === McpRuntime::origin(), 403);
        abort_if(strlen($r->getContent()) > 65536, 413);
        $token = $r->is('oauth/token');
        if ($token || $r->isMethod('GET')) {
            if ($r->input('resource') !== McpRuntime::resource()) {
                return response()->json(['error' => 'invalid_target'], 400);
            }
            $client = $r->input('client_id');
            if (! is_string($client) || strlen($client) > 100) {
                return response()->json(['error' => 'invalid_client'], 400);
            }
            $g = AiGrant::query()->where('oauth_client_id', $client)->where('resource', McpRuntime::resource())->first();
            if ($g === null || $g->revoked_at !== null || $g->expires_at->isPast()) {
                return response()->json(['error' => 'invalid_client'], 400);
            }
            if (! $token && ($r->input('response_type') !== 'code' || $r->input('code_challenge_method') !== 'S256' || ! is_string($r->input('code_challenge')) || $r->input('scope') !== 'mcp:use')) {
                return response()->json(['error' => 'invalid_request'], 400);
            }
            if ($token && ! in_array($r->input('grant_type'), ['authorization_code', 'refresh_token'], true)) {
                return response()->json(['error' => 'unsupported_grant_type'], 400);
            }
        }
        $response = $next($r);
        if (! $token || $response->getStatusCode() !== 200) {
            return $response;
        }
        // Passport handles signatures and PKCE. Bind the newly issued token's database ID to the resource.
        $data = json_decode((string) $response->getContent(), true);
        $jwt = $data['access_token'] ?? null;
        if (! is_string($jwt)) {
            return response()->json(['error' => 'server_error'], 500);
        }
        $parts = explode('.', $jwt);
        $decoded = isset($parts[1]) ? base64_decode(strtr($parts[1], '-_', '+/'), true) : false;
        $claims = $decoded === false ? null : json_decode($decoded, true);
        $id = $claims['jti'] ?? null;
        if (! is_string($id)) {
            return response()->json(['error' => 'server_error'], 500);
        }
        $bound = DB::transaction(function () use ($g, $id) {
            $grant = AiGrant::query()->lockForUpdate()->findOrFail($g->id);
            app(AiAccess::class)->validate($grant);
            if ($grant->resource !== McpRuntime::resource()) {
                return false;
            }
            $row = DB::table('oauth_access_tokens')->where('id', $id)->where('client_id', $grant->oauth_client_id)->where('user_id', $grant->user_id)->where('revoked', false)->first();
            if ($row === null) {
                return false;
            }
            DB::table('mcp_token_resources')->insert(['token_id' => $id, 'ai_grant_id' => $grant->id, 'resource' => $grant->resource, 'created_at' => now()]);

            return true;
        }, 3);
        if (! $bound) {
            return response()->json(['error' => 'invalid_grant'], 400);
        }

        return $response;
    }
}
