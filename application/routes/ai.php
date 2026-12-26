<?php

use App\Http\Middleware\AiGrantAuth;
use App\Http\Middleware\McpOAuthPolicy;
use App\Mcp\Servers\SiteManagerServer;
use App\Services\McpRuntime;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Passport\Http\Controllers\AccessTokenController;
use Laravel\Passport\Http\Controllers\ApproveAuthorizationController;
use Laravel\Passport\Http\Controllers\AuthorizationController;
use Laravel\Passport\Http\Controllers\DenyAuthorizationController;

if (app()->environment('local', 'testing') || McpRuntime::remote()) {
    Mcp::web('/mcp', SiteManagerServer::class)->middleware([AiGrantAuth::class, 'throttle:60,1']);
    Route::get('/.well-known/oauth-protected-resource', fn () => response()->json(['resource' => McpRuntime::resource(), 'authorization_servers' => [McpRuntime::origin()], 'scopes_supported' => ['mcp:use']]))->name('mcp.oauth.protected-resource');
    Route::get('/.well-known/oauth-protected-resource/mcp', fn () => response()->json(['resource' => McpRuntime::resource(), 'authorization_servers' => [McpRuntime::origin()], 'scopes_supported' => ['mcp:use']]));
    Route::get('/.well-known/oauth-authorization-server', fn () => response()->json(['issuer' => McpRuntime::origin(), 'authorization_endpoint' => McpRuntime::origin().'/oauth/authorize', 'token_endpoint' => McpRuntime::origin().'/oauth/token', 'response_types_supported' => ['code'], 'grant_types_supported' => ['authorization_code', 'refresh_token'], 'code_challenge_methods_supported' => ['S256'], 'token_endpoint_auth_methods_supported' => ['none'], 'scopes_supported' => ['mcp:use']]));
    Route::prefix('oauth')->name('passport.')->middleware(McpOAuthPolicy::class)->group(function () {
        Route::post('token', [AccessTokenController::class, 'issueToken'])->middleware('throttle:20,1')->name('token');
        Route::get('authorize', [AuthorizationController::class, 'authorize'])->middleware(['web', 'throttle:30,1'])->name('authorizations.authorize');
        Route::post('authorize', [ApproveAuthorizationController::class, 'approve'])->middleware(['web', 'auth', 'verified'])->name('authorizations.approve');
        Route::delete('authorize', [DenyAuthorizationController::class, 'deny'])->middleware(['web', 'auth', 'verified'])->name('authorizations.deny');
    });
}
