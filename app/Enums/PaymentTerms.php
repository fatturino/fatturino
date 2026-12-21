<?php

namespace App\Enums;

enum PaymentTerms: string
{
    case TP01 = 'TP01';
    case TP02 = 'TP02';
    case TP03 = 'TP03';

    public function label(): string
    {
        return match ($this) {
            self::TP01 => __('app.enums.payment_terms.TP01'),
            self::TP02 => __('app.enums.payment_terms.TP02'),
            self::TP03 => __('app.enums.payment_terms.TP03'),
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
            fn (self $term) => ['id' => $term->value, 'name' => $term->value.' - '.$term->label()],
            self::cases()
        );
    }
}
