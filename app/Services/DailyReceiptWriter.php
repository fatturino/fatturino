<?php

namespace App\Services;

use App\Enums\DailyReceiptStatus;
use App\Enums\FiscalRegime;
use App\Enums\VatRate;
use App\Models\DailyReceipt;
use App\Models\DailyReceiptLine;
use App\Support\VatSplit;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DailyReceiptWriter
{
    /**
     * @param  array{
     *     public_id?: ?string,
     *     date: string,
     *     status: string,
     *     regime: string,
     *     notes?: ?string,
     *     lines: list<array{description?: ?string, gross_cents: int, vat_rate?: ?string}>
     * }  $payload
     */
    public function save(?DailyReceipt $day, array $payload): DailyReceipt
    {
        $status = DailyReceiptStatus::from($payload['status']);
        $regime = FiscalRegime::from($payload['regime']);

        if (! in_array($regime, [FiscalRegime::RF01, FiscalRegime::RF19], true)) {
            throw new InvalidArgumentException('Only RF01 and RF19 are supported for daily receipts.');
        }

        $lines = array_values($payload['lines'] ?? []);
        if ($lines === []) {
            throw new InvalidArgumentException('Daily receipts require at least one sale.');
        }

        return DB::transaction(function () use ($day, $payload, $status, $regime, $lines) {
            $day ??= new DailyReceipt;

            if (! $day->exists && ! empty($payload['public_id'])) {
                $day->public_id = strtolower((string) $payload['public_id']);
            }

            $date = (string) $payload['date'];
            $this->assertUniqueDate($day, $date);

            $day->fill([
                'date' => $date,
                'status' => $status,
                'regime_at_save' => $regime,
                'notes' => $payload['notes'] ?? null,
                'total_cents' => 0,
            ]);
            $day->save();
            $day->lines()->delete();

            $total = 0;
            foreach ($lines as $index => $line) {
                $gross = max(0, (int) ($line['gross_cents'] ?? 0));
                $description = filled($line['description'] ?? null)
                    ? trim((string) $line['description'])
                    : null;

                if ($regime === FiscalRegime::RF19) {
                    DailyReceiptLine::create([
                        'daily_receipt_id' => $day->id,
                        'position' => $index,
                        'description' => $description,
                        'vat_rate' => null,
                        'gross_cents' => $gross,
                        'taxable_cents' => $gross,
                        'vat_cents' => 0,
                    ]);
                    $total += $gross;

                    continue;
                }

                $vatRate = VatRate::from((string) ($line['vat_rate'] ?? ''));
                $split = VatSplit::fromGross($gross, $vatRate);

                DailyReceiptLine::create([
                    'daily_receipt_id' => $day->id,
                    'position' => $index,
                    'description' => $description,
                    'vat_rate' => $vatRate,
                    'gross_cents' => $gross,
                    'taxable_cents' => $split['taxable_cents'],
                    'vat_cents' => $split['vat_cents'],
                ]);
                $total += $gross;
            }

            $day->forceFill(['total_cents' => $total])->save();

            return $day->fresh(['lines']);
        });
    }

    private function assertUniqueDate(DailyReceipt $day, string $date): void
    {
        $exists = DailyReceipt::query()
            ->whereDate('date', $date)
            ->when($day->exists, fn ($query) => $query->where('id', '!=', $day->id))
            ->exists();

        if ($exists) {
            throw new InvalidArgumentException('A daily receipt closure already exists for this date.');
        }
    }
}
