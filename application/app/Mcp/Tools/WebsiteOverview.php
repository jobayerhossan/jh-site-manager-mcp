<?php

namespace App\Mcp\Tools;

use App\Services\AiAccess;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_website_overview')]
#[Description('Return the authorized website and its last reported monitoring and WordPress data. No live checks.')]
#[IsReadOnly]
class WebsiteOverview extends Tool
{
    public function handle(AiAccess $access): Response
    {
        return Response::text(json_encode($access->overview($access->current()), JSON_THROW_ON_ERROR));
    }
}
