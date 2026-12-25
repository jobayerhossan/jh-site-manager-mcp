<?php
use App\Http\Middleware\LocalProbeAuth;
use App\Mcp\Servers\SiteManagerServer;
use Laravel\Mcp\Facades\Mcp;
Mcp::web('/mcp', SiteManagerServer::class)->middleware(LocalProbeAuth::class);
