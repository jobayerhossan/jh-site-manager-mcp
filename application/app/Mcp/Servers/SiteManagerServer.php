<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\CompleteTask;
use App\Mcp\Tools\ListClients;
use App\Mcp\Tools\ListMaintenanceRecords;
use App\Mcp\Tools\ListTasks;
use App\Mcp\Tools\ListWebsites;
use App\Mcp\Tools\WebsiteOverview;
use App\Mcp\Tools\WorkspaceSummary;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('JH Site Manager')]
#[Version('0.2.0-dev')]
class SiteManagerServer extends Server
{
    protected array $tools = [WebsiteOverview::class, ListTasks::class, CompleteTask::class, ListWebsites::class, ListClients::class, WorkspaceSummary::class, ListMaintenanceRecords::class];
}
