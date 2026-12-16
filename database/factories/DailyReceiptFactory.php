<?php

namespace Database\Factories;

use App\Enums\DailyReceiptStatus;
use App\Enums\FiscalRegime;
use App\Enums\VatRate;
use App\Models\DailyReceipt;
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
        $date = now()->toDateString();
        $year = (int) now()->format('Y');
        $gross = 12200;
        $split = VatSplit::fromGross($gross, VatRate::R22);

        return [
            'date' => $date,
            'progressive_year' => $year,
            'progressive_number' => fake()->unique()->numberBetween(1, 1_000_000),
            'status' => DailyReceiptStatus::Confirmed,
            'regime_at_save' => FiscalRegime::RF01,
            'description' => 'Abbonamento',
            'vat_rate' => VatRate::R22,
            'taxable_cents' => $split['taxable_cents'],
            'vat_cents' => $split['vat_cents'],
            'gross_cents' => $gross,
            'transaction_number' => null,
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
            'vat_rate' => null,
            'taxable_cents' => $totalCents,
            'vat_cents' => 0,
            'gross_cents' => $totalCents,
        ]);
    }
}
