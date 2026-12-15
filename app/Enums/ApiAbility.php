<?php

namespace App\Enums;

/**
 * Abilities granted to Sanctum personal access tokens for /api/v1.
 *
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
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
