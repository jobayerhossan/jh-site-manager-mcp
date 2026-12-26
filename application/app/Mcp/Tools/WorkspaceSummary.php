<?php

namespace App\Mcp\Tools;

use App\Services\AiAccess;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_workspace_summary')]
#[Description('Return aggregate counts for authorized active websites, clients, open tasks, renewals, and reported backups. No live checks.')]
#[IsReadOnly]
class WorkspaceSummary extends Tool
{
    public function handle(AiAccess $access): Response
    {
        return Response::text(json_encode($access->summary($access->current()), JSON_THROW_ON_ERROR));
    }
}
