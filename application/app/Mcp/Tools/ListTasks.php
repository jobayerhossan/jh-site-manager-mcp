<?php

namespace App\Mcp\Tools;

use App\Services\AiAccess;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_open_tasks')]
#[Description('Return up to 100 open maintenance tasks for the explicitly authorized website.')]
#[IsReadOnly]
class ListTasks extends Tool
{
    public function handle(AiAccess $access): Response
    {
        return Response::text(json_encode($access->tasks($access->current()), JSON_THROW_ON_ERROR));
    }
}
