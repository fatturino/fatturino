<?php

namespace App\Mcp\Servers;

use App\Mcp\Methods\ListAuthorizedTools;
use App\Mcp\Tools\CreateContactTool;
use App\Mcp\Tools\CreateSelfInvoiceTool;
use App\Mcp\Tools\GetSelfInvoiceTool;
use App\Mcp\Tools\ListSelfInvoicesTool;
use App\Mcp\Tools\SearchContactsTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Tool;

#[Name('Fatturino')]
#[Version('1.0.0')]
#[Instructions('Manage supplier contacts and draft self-invoices (autofatture) for this Fatturino instance. Search or create contacts, list or get existing self-invoices, and create draft self-invoices. Never send documents to SDI.')]
class FatturinoServer extends Server
{
    /**
     * @var array<int, class-string<Tool>>
     */
    protected array $tools = [
        SearchContactsTool::class,
        CreateContactTool::class,
        ListSelfInvoicesTool::class,
        GetSelfInvoiceTool::class,
        CreateSelfInvoiceTool::class,
    ];

    /**
     * @var array<int, class-string<Server\Resource>>
     */
    protected array $resources = [];

    /**
     * @var array<int, class-string<Prompt>>
     */
    protected array $prompts = [];

    protected function boot(): void
    {
        $this->addMethod('tools/list', ListAuthorizedTools::class);
    }
}
