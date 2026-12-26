<?php

namespace App\Mcp\Tools;

use App\Services\AiAccess;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_open_tasks')]
#[Description('List open tasks across all authorized websites or filter by website_id. Paginate with next_after_id.')]
#[IsReadOnly]
class ListTasks extends Tool
{
    public function schema(JsonSchema $schema): array
    {
        return ['website_id' => $schema->integer(), 'after_id' => $schema->integer(), 'limit' => $schema->integer()];
    }

    public function handle(Request $r, AiAccess $access): Response
    {
        $d = $r->validate(['website_id' => 'nullable|integer|min:1', 'after_id' => 'nullable|integer|min:0', 'limit' => 'nullable|integer|min:1|max:100']);

        return Response::text(json_encode($access->tasks($access->current(), isset($d['website_id']) ? (int) $d['website_id'] : null, (int) ($d['after_id'] ?? 0), (int) ($d['limit'] ?? 50)), JSON_THROW_ON_ERROR));
    }
}
