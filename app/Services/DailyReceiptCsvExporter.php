<?php

namespace App\Services;

use App\Enums\DailyReceiptStatus;
use App\Enums\FiscalRegime;
use App\Models\DailyReceipt;
use App\Models\DailyReceiptLine;
use Illuminate\Support\Collection;

class DailyReceiptCsvExporter
{
    /**
     * @return array{filename: string, content: string}
     */
    public function export(
        string $from,
        string $to,
        FiscalRegime $formatRegime,
        bool $includeDrafts = false,
    ): array {
        $days = DailyReceipt::query()
            ->with('lines')
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->when(
                ! $includeDrafts,
                fn ($query) => $query->where('status', DailyReceiptStatus::Confirmed->value)
            )
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $content = $formatRegime === FiscalRegime::RF19
            ? $this->buildRf19($days)
            : $this->buildRf01($days);

        return [
            'filename' => sprintf('daily-receipts-%s_%s.csv', $from, $to),
            'content' => "\xEF\xBB\xBF".$content,
        ];
    }

    /**
     * @param  Collection<int, DailyReceipt>  $days
     */
    private function buildRf01(Collection $days): string
    {
        $rows = [[
            'data',
            'aliquota_iva',
            'imponibile',
            'iva',
            'totale_riga',
            'note',
            'stato',
        ]];

        foreach ($days as $day) {
            $date = $day->date->format('Y-m-d');
            $notes = (string) ($day->notes ?? '');
            $status = $day->status->value;

            if ($day->regime_at_save === FiscalRegime::RF01 && $day->lines->isNotEmpty()) {
                $buckets = [];
                foreach ($day->lines as $line) {
                    /** @var DailyReceiptLine $line */
                    $rate = $line->vat_rate?->value ?? '';
                    if (! isset($buckets[$rate])) {
                        $buckets[$rate] = [
                            'taxable' => 0,
                            'vat' => 0,
                            'gross' => 0,
                        ];
                    }
                    $buckets[$rate]['taxable'] += (int) $line->taxable_cents;
                    $buckets[$rate]['vat'] += (int) $line->vat_cents;
                    $buckets[$rate]['gross'] += (int) $line->gross_cents;
                }

                ksort($buckets);
                foreach ($buckets as $rate => $totals) {
                    $rows[] = [
                        $date,
                        $rate,
                        $this->formatEuros($totals['taxable']),
                        $this->formatEuros($totals['vat']),
                        $this->formatEuros($totals['gross']),
                        $notes,
                        $status,
                    ];
                }

                continue;
            }

            $rows[] = [
                $date,
                '',
                '',
                '',
                $this->formatEuros((int) $day->total_cents),
                $notes,
                $status,
            ];
        }

        return $this->toCsv($rows);
    }

    /**
     * @param  Collection<int, DailyReceipt>  $days
     */
    private function buildRf19(Collection $days): string
    {
        $rows = [['data', 'totale', 'note', 'stato']];

        foreach ($days as $day) {
            $rows[] = [
                $day->date->format('Y-m-d'),
                $this->formatEuros((int) $day->total_cents),
                (string) ($day->notes ?? ''),
                $day->status->value,
            ];
        }

        return $this->toCsv($rows);
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function toCsv(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return '';
        }

        foreach ($rows as $row) {
            fputcsv($handle, $row, ';');
        }

        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return $csv;
    }

    private function formatEuros(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '');
    }
}
