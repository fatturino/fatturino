<?php

namespace App\Support;

use App\Enums\VatRate;

final class VatSplit
{
    /**
     * Split a gross (VAT-inclusive) amount into taxable + VAT cents.
     *
     * @return array{taxable_cents: int, vat_cents: int}
     */
    public static function fromGross(int $grossCents, VatRate $rate): array
    {
        $gross = max(0, $grossCents);
        $percent = $rate->percent();

        if ($percent <= 0.0 || $gross === 0) {
            return [
                'taxable_cents' => $gross,
                'vat_cents' => 0,
            ];
        }

        $taxable = (int) round($gross * 100 / (100 + $percent));
        $vat = $gross - $taxable;

        return [
            'taxable_cents' => $taxable,
            'vat_cents' => $vat,
        ];
    }
}
