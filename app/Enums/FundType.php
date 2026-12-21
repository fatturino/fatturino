<?php

namespace App\Enums;

enum FundType: string
{
    case TC01 = 'TC01';
    case TC02 = 'TC02';
    case TC03 = 'TC03';
    case TC04 = 'TC04';
    case TC05 = 'TC05';
    case TC06 = 'TC06';
    case TC07 = 'TC07';
    case TC08 = 'TC08';
    case TC09 = 'TC09';
    case TC10 = 'TC10';
    case TC11 = 'TC11';
    case TC12 = 'TC12';
    case TC13 = 'TC13';
    case TC14 = 'TC14';
    case TC15 = 'TC15';
    case TC16 = 'TC16';
    case TC17 = 'TC17';
    case TC18 = 'TC18';
    case TC19 = 'TC19';
    case TC20 = 'TC20';
    case TC21 = 'TC21';
    case TC22 = 'TC22';

    public function label(): string
    {
        return match ($this) {
            self::TC01 => __('app.enums.fund_type.TC01'),
            self::TC02 => __('app.enums.fund_type.TC02'),
            self::TC03 => __('app.enums.fund_type.TC03'),
            self::TC04 => __('app.enums.fund_type.TC04'),
            self::TC05 => __('app.enums.fund_type.TC05'),
            self::TC06 => __('app.enums.fund_type.TC06'),
            self::TC07 => __('app.enums.fund_type.TC07'),
            self::TC08 => __('app.enums.fund_type.TC08'),
            self::TC09 => __('app.enums.fund_type.TC09'),
            self::TC10 => __('app.enums.fund_type.TC10'),
            self::TC11 => __('app.enums.fund_type.TC11'),
            self::TC12 => __('app.enums.fund_type.TC12'),
            self::TC13 => __('app.enums.fund_type.TC13'),
            self::TC14 => __('app.enums.fund_type.TC14'),
            self::TC15 => __('app.enums.fund_type.TC15'),
            self::TC16 => __('app.enums.fund_type.TC16'),
            self::TC17 => __('app.enums.fund_type.TC17'),
            self::TC18 => __('app.enums.fund_type.TC18'),
            self::TC19 => __('app.enums.fund_type.TC19'),
            self::TC20 => __('app.enums.fund_type.TC20'),
            self::TC21 => __('app.enums.fund_type.TC21'),
            self::TC22 => __('app.enums.fund_type.TC22'),
        };
    }

    /**
     * Default contribution percentage for each fund type.
     */
    public function defaultPercent(): string
    {
        return match ($this) {
            self::TC04, self::TC09, self::TC11 => '2.00',
            self::TC10 => '5.00',
            default => '4.00',
        };
    }

    /**
     * Options array for select dropdowns.
     *
     * @return array<int, array{id: string, name: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type) => ['id' => $type->value, 'name' => $type->value.' - '.$type->label()],
            self::cases()
        );
    }
}
