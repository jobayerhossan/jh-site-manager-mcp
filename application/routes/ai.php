<?php

use App\Http\Middleware\AiGrantAuth;
use App\Mcp\Servers\SiteManagerServer;
use Laravel\Mcp\Facades\Mcp;

if (app()->environment('local', 'testing')) {
    Mcp::web('/mcp', SiteManagerServer::class)->middleware([AiGrantAuth::class, 'throttle:60,1']);
    Mcp::oauthRoutes('oauth', false);
}
