<?php

namespace App\Enums;

use App\Mcp\Tools\CreateContactTool;
use App\Mcp\Tools\CreateSelfInvoiceTool;
use App\Mcp\Tools\GetSelfInvoiceTool;
use App\Mcp\Tools\ListSelfInvoicesTool;
use App\Mcp\Tools\SearchContactsTool;
use Laravel\Mcp\Server\Tool;

/**
 * Abilities granted to Sanctum personal access tokens for /api/v1.
 *
 * MCP OAuth tokens reuse the same domain ability strings (plus Passport floor mcp:use).
 * Separate from EnvironmentCapabilities (demo/cloud product gates).
 * Only cases wired to live endpoints belong here; expand with each new /api/v1 route.
 */
enum ApiAbility: string
{
    case AtecoRead = 'ateco:read';
    case ContactsRead = 'contacts:read';
    case ContactsWrite = 'contacts:write';
    case SalesInvoicesWrite = 'sales-invoices:write';
    case SelfInvoicesRead = 'self-invoices:read';
    case SelfInvoicesWrite = 'self-invoices:write';

    public function label(): string
    {
        return match ($this) {
            self::AtecoRead => __('app.api_keys.abilities.ateco_read'),
            self::ContactsRead => __('app.api_keys.abilities.contacts_read'),
            self::ContactsWrite => __('app.api_keys.abilities.contacts_write'),
            self::SalesInvoicesWrite => __('app.api_keys.abilities.sales_invoices_write'),
            self::SelfInvoicesRead => __('app.api_keys.abilities.self_invoices_read'),
            self::SelfInvoicesWrite => __('app.api_keys.abilities.self_invoices_write'),
        };
    }

    /**
     * Domain abilities selectable at MCP OAuth consent (parity with MCP tools).
     *
     * @return list<self>
     */
    public static function mcpCases(): array
    {
        return [
            self::ContactsRead,
            self::ContactsWrite,
            self::SelfInvoicesRead,
            self::SelfInvoicesWrite,
        ];
    }

    /**
     * @return list<string>
     */
    public static function mcpValues(): array
    {
        return array_map(
            static fn (self $ability): string => $ability->value,
            self::mcpCases(),
        );
    }

    /**
     * MCP tool class → required domain ability.
     *
     * @return array<class-string<Tool>, self>
     */
    public static function mcpToolMap(): array
    {
        return [
            SearchContactsTool::class => self::ContactsRead,
            CreateContactTool::class => self::ContactsWrite,
            ListSelfInvoicesTool::class => self::SelfInvoicesRead,
            GetSelfInvoiceTool::class => self::SelfInvoicesRead,
            CreateSelfInvoiceTool::class => self::SelfInvoicesWrite,
        ];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
