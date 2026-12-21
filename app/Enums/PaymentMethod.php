<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case MP01 = 'MP01';
    case MP02 = 'MP02';
    case MP03 = 'MP03';
    case MP04 = 'MP04';
    case MP05 = 'MP05';
    case MP06 = 'MP06';
    case MP07 = 'MP07';
    case MP08 = 'MP08';
    case MP09 = 'MP09';
    case MP10 = 'MP10';
    case MP11 = 'MP11';
    case MP12 = 'MP12';
    case MP13 = 'MP13';
    case MP14 = 'MP14';
    case MP15 = 'MP15';
    case MP16 = 'MP16';
    case MP17 = 'MP17';
    case MP18 = 'MP18';
    case MP19 = 'MP19';
    case MP20 = 'MP20';
    case MP21 = 'MP21';
    case MP22 = 'MP22';
    case MP23 = 'MP23';

    public function label(): string
    {
        return match ($this) {
            self::MP01 => __('app.enums.payment_method.MP01'),
            self::MP02 => __('app.enums.payment_method.MP02'),
            self::MP03 => __('app.enums.payment_method.MP03'),
            self::MP04 => __('app.enums.payment_method.MP04'),
            self::MP05 => __('app.enums.payment_method.MP05'),
            self::MP06 => __('app.enums.payment_method.MP06'),
            self::MP07 => __('app.enums.payment_method.MP07'),
            self::MP08 => __('app.enums.payment_method.MP08'),
            self::MP09 => __('app.enums.payment_method.MP09'),
            self::MP10 => __('app.enums.payment_method.MP10'),
            self::MP11 => __('app.enums.payment_method.MP11'),
            self::MP12 => __('app.enums.payment_method.MP12'),
            self::MP13 => __('app.enums.payment_method.MP13'),
            self::MP14 => __('app.enums.payment_method.MP14'),
            self::MP15 => __('app.enums.payment_method.MP15'),
            self::MP16 => __('app.enums.payment_method.MP16'),
            self::MP17 => __('app.enums.payment_method.MP17'),
            self::MP18 => __('app.enums.payment_method.MP18'),
            self::MP19 => __('app.enums.payment_method.MP19'),
            self::MP20 => __('app.enums.payment_method.MP20'),
            self::MP21 => __('app.enums.payment_method.MP21'),
            self::MP22 => __('app.enums.payment_method.MP22'),
            self::MP23 => __('app.enums.payment_method.MP23'),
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
            fn (self $method) => ['id' => $method->value, 'name' => $method->value.' - '.$method->label()],
            self::cases()
        );
    }
}
