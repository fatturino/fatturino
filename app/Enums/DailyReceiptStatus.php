<?php

namespace App\Enums;

enum DailyReceiptStatus: string
{
    case Draft = 'draft';
    case Confirmed = 'confirmed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('app.receipts.status_draft'),
            self::Confirmed => __('app.receipts.status_confirmed'),
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Confirmed => 'success',
        };
    }
}
