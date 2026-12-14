<?php

namespace Database\Factories;

use App\Enums\DailyReceiptStatus;
use App\Enums\FiscalRegime;
use App\Enums\VatRate;
use App\Models\DailyReceipt;
use App\Models\DailyReceiptLine;
use App\Support\VatSplit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyReceipt>
 */
class DailyReceiptFactory extends Factory
{
    protected $model = DailyReceipt::class;

    public function definition(): array
    {
        return [
            'date' => now()->toDateString(),
            'status' => DailyReceiptStatus::Confirmed,
            'regime_at_save' => FiscalRegime::RF01,
            'total_cents' => 0,
            'notes' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => [
            'status' => DailyReceiptStatus::Draft,
        ]);
    }

    public function confirmed(): static
    {
        return $this->state(fn () => [
            'status' => DailyReceiptStatus::Confirmed,
        ]);
    }

    public function rf19(int $totalCents = 15000): static
    {
        return $this->state(fn () => [
            'regime_at_save' => FiscalRegime::RF19,
            'total_cents' => $totalCents,
        ])->afterCreating(function (DailyReceipt $day) use ($totalCents) {
            if ($day->lines()->exists()) {
                return;
            }

            DailyReceiptLine::factory()->create([
                'daily_receipt_id' => $day->id,
                'position' => 0,
                'description' => null,
                'vat_rate' => null,
                'gross_cents' => $totalCents,
                'taxable_cents' => $totalCents,
                'vat_cents' => 0,
            ]);
            $day->recalculateTotalFromLines();
        });
    }

    public function withVatLines(int $gross22 = 12200): static
    {
        return $this->afterCreating(function (DailyReceipt $day) use ($gross22) {
            $rate = VatRate::R22;
            $split = VatSplit::fromGross($gross22, $rate);
            DailyReceiptLine::factory()->create([
                'daily_receipt_id' => $day->id,
                'position' => 0,
                'vat_rate' => $rate,
                'gross_cents' => $gross22,
                'taxable_cents' => $split['taxable_cents'],
                'vat_cents' => $split['vat_cents'],
            ]);
            $day->recalculateTotalFromLines();
        });
    }
}
