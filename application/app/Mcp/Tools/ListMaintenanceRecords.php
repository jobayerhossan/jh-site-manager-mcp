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

#[Name('list_maintenance_records')]
#[Description('List tasks, renewals or reported backups across authorized websites. Filter by website_id and status; paginate using next_after_id.')]
#[IsReadOnly]
class ListMaintenanceRecords extends Tool
{
    public function schema(JsonSchema $schema): array
    {
        return ['kind' => $schema->string()->enum(['tasks', 'renewals', 'backups'])->required(), 'website_id' => $schema->integer(), 'status' => $schema->string(), 'after_id' => $schema->integer(), 'limit' => $schema->integer()];
    }

    public function handle(Request $r, AiAccess $access): Response
    {
        $d = $r->validate(['kind' => 'required|in:tasks,renewals,backups', 'website_id' => 'nullable|integer|min:1', 'status' => 'nullable|string|max:30', 'after_id' => 'nullable|integer|min:0', 'limit' => 'nullable|integer|min:1|max:100']);

        return Response::text(json_encode($access->records($access->current(), $d['kind'], isset($d['website_id']) ? (int) $d['website_id'] : null, $d['status'] ?? null, (int) ($d['after_id'] ?? 0), (int) ($d['limit'] ?? 50)), JSON_THROW_ON_ERROR));
    }
}
