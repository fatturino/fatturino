<?php

namespace App\Support;

use App\Settings\CompanySettings;

final class FiscalYearConfirmation
{
    public static function currentYear(): int
    {
        return (int) now()->year;
    }

    public static function needsConfirmation(?CompanySettings $settings = null): bool
    {
        $settings ??= app(CompanySettings::class);

        return (int) $settings->fiscal_year_confirmed !== self::currentYear();
    }

    public static function confirmCurrentYear(?CompanySettings $settings = null): void
    {
        $settings ??= app(CompanySettings::class);
        $year = self::currentYear();
        $settings->fiscal_year_confirmed = $year;
        $settings->save();
        session(['fiscal_year' => $year]);
    }
}
