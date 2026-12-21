<?php

namespace App\Enums;

enum SalesDocumentType: string
{
    case TD01 = 'TD01';
    case TD02 = 'TD02';
    case TD03 = 'TD03';
    case TD04 = 'TD04';
    case TD06 = 'TD06';
    case TD24 = 'TD24';
    case TD25 = 'TD25';

    public function label(): string
    {
        return match ($this) {
            self::TD01 => __('app.enums.sales_document_type.TD01'),
            self::TD02 => __('app.enums.sales_document_type.TD02'),
            self::TD03 => __('app.enums.sales_document_type.TD03'),
            self::TD04 => __('app.enums.sales_document_type.TD04'),
            self::TD06 => __('app.enums.sales_document_type.TD06'),
            self::TD24 => __('app.enums.sales_document_type.TD24'),
            self::TD25 => __('app.enums.sales_document_type.TD25'),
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
