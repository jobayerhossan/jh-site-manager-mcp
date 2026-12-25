<?php
namespace App\Mcp\Servers;
use App\Mcp\Tools\GetServerInfo;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;
#[Name('jh-laravel-sdk-probe')]
#[Version('0.0.1')]
class SiteManagerServer extends Server
{
    protected array $tools = [GetServerInfo::class];
}
