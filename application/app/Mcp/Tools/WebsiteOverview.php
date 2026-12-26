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

#[Name('get_website_overview')]
#[Description('Return one authorized website and its last reported monitoring and WordPress data. Use website_id from list_websites. Omit only for single-website grants. No live checks.')]
#[IsReadOnly]
class WebsiteOverview extends Tool
{
    public function schema(JsonSchema $schema): array
    {
        return ['website_id' => $schema->integer()];
    }

    public function handle(Request $r, AiAccess $access): Response
    {
        $d = $r->validate(['website_id' => 'nullable|integer|min:1']);

        return Response::text(json_encode($access->overview($access->current(), isset($d['website_id']) ? (int) $d['website_id'] : null), JSON_THROW_ON_ERROR));
    }
}
