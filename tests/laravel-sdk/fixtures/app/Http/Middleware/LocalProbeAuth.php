<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class LocalProbeAuth
{
    public function handle(Request $request, Closure $next)
    {
        $secret = getenv('JH_LOCAL_PROBE_TOKEN');
        if (!$secret || !hash_equals($secret, (string) $request->bearerToken())) {
            return response()->json(['error'=>'unauthorized'], 401);
        }
        return $next($request);
    }
}
