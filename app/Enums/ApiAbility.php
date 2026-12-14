<?php

namespace App\Enums;

/**
 * Abilities granted to Sanctum personal access tokens for /api/v1.
 *
 * Separate from EnvironmentCapabilities (demo/cloud product gates).
 * Only cases wired to live endpoints belong here until later API slices.
 */
enum ApiAbility: string
{
    case AtecoRead = 'ateco:read';
    case SalesInvoicesWrite = 'sales-invoices:write';

    public function label(): string
    {
        return match ($this) {
            self::AtecoRead => __('app.api_keys.abilities.ateco_read'),
            self::SalesInvoicesWrite => __('app.api_keys.abilities.sales_invoices_write'),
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
