<?php

namespace Database\Factories;

use App\Enums\VatRate;
use App\Models\DailyReceipt;
use App\Models\DailyReceiptLine;
use App\Support\VatSplit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyReceiptLine>
 */
class DailyReceiptLineFactory extends Factory
{
    protected $model = DailyReceiptLine::class;

    public function definition(): array
    {
        $gross = 12200;
        $rate = VatRate::R22;
        $split = VatSplit::fromGross($gross, $rate);

        return [
            'daily_receipt_id' => DailyReceipt::factory(),
            'position' => 0,
            'description' => null,
            'vat_rate' => $rate,
            'gross_cents' => $gross,
            'taxable_cents' => $split['taxable_cents'],
            'vat_cents' => $split['vat_cents'],
        ];
    }
}
