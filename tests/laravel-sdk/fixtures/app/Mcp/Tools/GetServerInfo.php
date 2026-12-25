<?php
namespace App\Mcp\Tools;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
#[Name('get_server_info')]
#[Description('Returns the identity of the isolated Laravel MCP proof of concept.')]
class GetServerInfo extends Tool
{
    public function handle(Request $request): Response
    {
        return Response::text(json_encode(['name'=>'JH Site Manager','readOnly'=>true,'runtime'=>'laravel-mcp'], JSON_THROW_ON_ERROR));
    }
}
