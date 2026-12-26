<?php

namespace App\Mcp\Tools;

use App\Services\AiAccess;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('complete_task')]
#[Description('Mark exactly one maintenance task complete with a fresh dashboard approval for the same task and AI connection. Never changes WordPress itself.')]
#[IsReadOnly(false)]
#[IsIdempotent(false)]
class CompleteTask extends Tool
{
    public function schema(JsonSchema $schema): array
    {
        return ['task_id' => $schema->integer()->required(), 'approval_id' => $schema->integer()->required()];
    }

    public function handle(Request $r, AiAccess $access): Response
    {
        $d = $r->validate(['task_id' => 'required|integer|min:1', 'approval_id' => 'required|integer|min:1']);
        $access->complete($access->current(true), (int) $d['task_id'], (int) $d['approval_id']);

        return Response::text('Task completed. Approval consumed.');
    }
}
