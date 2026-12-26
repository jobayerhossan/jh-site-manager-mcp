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

#[Name('list_websites')]
#[Description('List authorized active websites with last monitoring observation and reported update counts. Paginate with next_after_id.')]
#[IsReadOnly]
class ListWebsites extends Tool
{
    public function schema(JsonSchema $schema): array
    {
        return ['after_id' => $schema->integer(), 'limit' => $schema->integer()];
    }

    public function handle(Request $r, AiAccess $access): Response
    {
        $d = $r->validate(['after_id' => 'nullable|integer|min:0', 'limit' => 'nullable|integer|min:1|max:50']);

        return Response::text(json_encode($access->websites($access->current(), (int) ($d['after_id'] ?? 0), (int) ($d['limit'] ?? 25)), JSON_THROW_ON_ERROR));
    }
}
