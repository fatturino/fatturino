<?php

namespace App\Enums;

enum FiscalRegime: string
{
    case RF01 = 'RF01';
    case RF02 = 'RF02';
    case RF03 = 'RF03';
    case RF04 = 'RF04';
    case RF05 = 'RF05';
    case RF06 = 'RF06';
    case RF07 = 'RF07';
    case RF08 = 'RF08';
    case RF09 = 'RF09';
    case RF10 = 'RF10';
    case RF11 = 'RF11';
    case RF12 = 'RF12';
    case RF13 = 'RF13';
    case RF14 = 'RF14';
    case RF15 = 'RF15';
    case RF16 = 'RF16';
    case RF17 = 'RF17';
    case RF18 = 'RF18';
    case RF19 = 'RF19';

    public function label(): string
    {
        return match ($this) {
            self::RF01 => __('app.enums.fiscal_regime.RF01'),
            self::RF02 => __('app.enums.fiscal_regime.RF02'),
            self::RF03 => __('app.enums.fiscal_regime.RF03'),
            self::RF04 => __('app.enums.fiscal_regime.RF04'),
            self::RF05 => __('app.enums.fiscal_regime.RF05'),
            self::RF06 => __('app.enums.fiscal_regime.RF06'),
            self::RF07 => __('app.enums.fiscal_regime.RF07'),
            self::RF08 => __('app.enums.fiscal_regime.RF08'),
            self::RF09 => __('app.enums.fiscal_regime.RF09'),
            self::RF10 => __('app.enums.fiscal_regime.RF10'),
            self::RF11 => __('app.enums.fiscal_regime.RF11'),
            self::RF12 => __('app.enums.fiscal_regime.RF12'),
            self::RF13 => __('app.enums.fiscal_regime.RF13'),
            self::RF14 => __('app.enums.fiscal_regime.RF14'),
            self::RF15 => __('app.enums.fiscal_regime.RF15'),
            self::RF16 => __('app.enums.fiscal_regime.RF16'),
            self::RF17 => __('app.enums.fiscal_regime.RF17'),
            self::RF18 => __('app.enums.fiscal_regime.RF18'),
            self::RF19 => __('app.enums.fiscal_regime.RF19'),
        };
    }

    /**
     * Whether this regime is currently enabled for selection.
     */
    public function isEnabled(): bool
    {
        return in_array($this, [self::RF01, self::RF19]);
    }

    /**
     * Options array for select dropdowns, filtered by enabled status.
     */
    public static function options(bool $onlyEnabled = true): array
    {
        $cases = $onlyEnabled
            ? array_filter(self::cases(), fn (self $r) => $r->isEnabled())
            : self::cases();

        return array_map(
            fn (self $r) => ['value' => $r->value, 'label' => $r->label()],
            array_values($cases)
        );
    }
}
