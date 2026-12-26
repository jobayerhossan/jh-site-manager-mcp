<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\CompleteTask;
use App\Mcp\Tools\ListTasks;
use App\Mcp\Tools\WebsiteOverview;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('JH Site Manager')]
#[Version('0.1.0-dev')]
class SiteManagerServer extends Server
{
    protected array $tools = [WebsiteOverview::class, ListTasks::class, CompleteTask::class];
}
