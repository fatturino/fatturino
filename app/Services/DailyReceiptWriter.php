<?php

namespace App\Services;

use App\Enums\DailyReceiptStatus;
use App\Enums\FiscalRegime;
use App\Enums\VatRate;
use App\Models\DailyReceipt;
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
     *     description?: ?string,
     *     gross_cents: int,
     *     vat_rate?: ?string,
     *     transaction_number?: ?string,
     *     notes?: ?string
     * }  $payload
     */
    public function save(?DailyReceipt $receipt, array $payload): DailyReceipt
    {
        return DB::transaction(fn () => $this->persist($receipt, $payload));
    }

    /**
     * @param  list<array{
     *     date: string,
     *     description?: ?string,
     *     gross_cents: int,
     *     vat_rate?: ?string,
     *     transaction_number?: ?string,
     *     notes?: ?string
     * }>  $rows
     * @return list<DailyReceipt>
     */
    public function createMany(array $rows, string $status, string $regime): array
    {
        if ($rows === []) {
            throw new InvalidArgumentException('Daily receipts require at least one sale.');
        }

        return DB::transaction(function () use ($rows, $status, $regime) {
            $created = [];

            foreach ($rows as $row) {
                $created[] = $this->persist(null, [
                    ...$row,
                    'status' => $status,
                    'regime' => $regime,
                ]);
            }

            return $created;
        });
    }

    /**
     * @param  array{
     *     public_id?: ?string,
     *     date: string,
     *     status: string,
     *     regime: string,
     *     description?: ?string,
     *     gross_cents: int,
     *     vat_rate?: ?string,
     *     transaction_number?: ?string,
     *     notes?: ?string
     * }  $payload
     */
    private function persist(?DailyReceipt $receipt, array $payload): DailyReceipt
    {
        $status = DailyReceiptStatus::from($payload['status']);
        $regime = FiscalRegime::from($payload['regime']);

        if (! in_array($regime, [FiscalRegime::RF01, FiscalRegime::RF19], true)) {
            throw new InvalidArgumentException('Only RF01 and RF19 are supported for daily receipts.');
        }

        $receipt ??= new DailyReceipt;

        if (! $receipt->exists && ! empty($payload['public_id'])) {
            $receipt->public_id = strtolower((string) $payload['public_id']);
        }

        $date = (string) $payload['date'];
        $year = (int) date('Y', strtotime($date));
        $gross = max(0, (int) ($payload['gross_cents'] ?? 0));
        $description = filled($payload['description'] ?? null)
            ? trim((string) $payload['description'])
            : null;
        $transactionNumber = filled($payload['transaction_number'] ?? null)
            ? trim((string) $payload['transaction_number'])
            : null;
        $notes = filled($payload['notes'] ?? null)
            ? trim((string) $payload['notes'])
            : null;

        if ($regime === FiscalRegime::RF19) {
            $vatRate = null;
            $taxable = $gross;
            $vat = 0;
        } else {
            $vatRate = VatRate::from((string) ($payload['vat_rate'] ?? ''));
            $split = VatSplit::fromGross($gross, $vatRate);
            $taxable = $split['taxable_cents'];
            $vat = $split['vat_cents'];
        }

        if (! $receipt->exists) {
            $receipt->progressive_year = $year;
            $receipt->progressive_number = $this->nextProgressiveNumber($year);
        }

        $receipt->fill([
            'date' => $date,
            'status' => $status,
            'regime_at_save' => $regime,
            'description' => $description,
            'vat_rate' => $vatRate,
            'taxable_cents' => $taxable,
            'vat_cents' => $vat,
            'gross_cents' => $gross,
            'transaction_number' => $transactionNumber,
            'notes' => $notes,
        ]);
        $receipt->save();

        return $receipt->fresh();
    }

    private function nextProgressiveNumber(int $year): int
    {
        // Postgres rejects FOR UPDATE with aggregates (MAX); lock the latest row instead.
        $max = DailyReceipt::query()
            ->where('progressive_year', $year)
            ->orderByDesc('progressive_number')
            ->lockForUpdate()
            ->value('progressive_number');

        return ((int) $max) + 1;
    }
}
