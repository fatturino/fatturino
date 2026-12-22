<?php

namespace App\Enums;

use App\Support\VatNormativeReferences;
use DateTimeInterface;

enum VatRate: string
{
    // Standard VAT rates
    case R22 = 'R22';
    case R10 = 'R10';
    case R5 = 'R5';
    case R4 = 'R4';

    // N1 - Excluded from VAT base (art. 15 DPR / art. 29 TU IVA)
    case N1 = 'N1';

    // N2 - Not subject to VAT
    case N2_1 = 'N2.1';
    case N2_2 = 'N2.2';

    // N3 - Not taxable (exports and similar)
    case N3_1 = 'N3.1';
    case N3_2 = 'N3.2';
    case N3_3 = 'N3.3';
    case N3_4 = 'N3.4';
    case N3_5 = 'N3.5';
    case N3_6 = 'N3.6';

    // N4 - Exempt
    case N4 = 'N4';

    // N5 - Margin scheme
    case N5 = 'N5';

    // N6 - Reverse charge
    case N6_1 = 'N6.1';
    case N6_2 = 'N6.2';
    case N6_3 = 'N6.3';
    case N6_4 = 'N6.4';
    case N6_5 = 'N6.5';
    case N6_6 = 'N6.6';
    case N6_7 = 'N6.7';
    case N6_8 = 'N6.8';
    case N6_9 = 'N6.9';

    // N7 - VAT paid in another EU country
    case N7 = 'N7';

    /**
     * VAT percentage (0.00 for all nature codes).
     */
    public function percent(): float
    {
        return match ($this) {
            self::R22 => 22.00,
            self::R10 => 10.00,
            self::R5 => 5.00,
            self::R4 => 4.00,
            default => 0.00,
        };
    }

    /**
     * SDI natura code, or null for standard taxed rates.
     */
    public function nature(): ?string
    {
        // Standard rates (R22, R10, R5, R4) have no natura code
        if (str_starts_with($this->value, 'R')) {
            return null;
        }

        return $this->value;
    }

    /**
     * Human-readable label for display in dropdowns.
     * Uses Testo Unico wording when $asOf is on/after 2027-01-01 (defaults to today).
     */
    public function label(DateTimeInterface|string|null $asOf = null): string
    {
        return VatNormativeReferences::vatRateLabel($this, $asOf);
    }

    /**
     * Options array for select dropdowns, ordered by percent desc then natura code.
     *
     * @return array<int, array{id: string, name: string}>
     */
    public static function options(DateTimeInterface|string|null $asOf = null): array
    {
        $cases = self::cases();

        usort($cases, function (self $a, self $b) {
            $percentDiff = $b->percent() <=> $a->percent();
            if ($percentDiff !== 0) {
                return $percentDiff;
            }

            return strcmp($a->value, $b->value);
        });

        return array_map(
            fn (self $rate) => ['id' => $rate->value, 'name' => $rate->label($asOf)],
            $cases
        );
    }
}
