<?php

namespace App\Services;

use App\Enums\FiscalRegime;
use App\Models\DailyReceipt;

class DailyReceiptCsvExporter
{
    /**
     * @return array{filename: string, content: string}
     */
    public function export(
        string $from,
        string $to,
        ?string $status = null,
    ): array {
        $receipts = DailyReceipt::query()
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->when(
                filled($status),
                fn ($query) => $query->where('status', $status)
            )
            ->orderBy('progressive_year')
            ->orderBy('progressive_number')
            ->orderBy('id')
            ->get();

        $rows = [[
            'data',
            'numero_progressivo',
            'descrizione',
            'imponibile',
            'aliquota',
            'importo_iva',
            'totale',
            'numero_transazione',
            'note',
        ]];

        foreach ($receipts as $receipt) {
            $isRf01 = $receipt->regime_at_save === FiscalRegime::RF01;

            $rows[] = [
                $receipt->date->format('Y-m-d'),
                (string) $receipt->progressive_number,
                (string) ($receipt->description ?? ''),
                $isRf01 ? $this->formatEuros((int) $receipt->taxable_cents) : '',
                $isRf01 ? (string) ($receipt->vat_rate?->value ?? '') : '',
                $isRf01 ? $this->formatEuros((int) $receipt->vat_cents) : '',
                $this->formatEuros((int) $receipt->gross_cents),
                (string) ($receipt->transaction_number ?? ''),
                (string) ($receipt->notes ?? ''),
            ];
        }

        return [
            'filename' => sprintf('daily-receipts-%s_%s.csv', $from, $to),
            // BOM + sep=; so Excel keeps semicolon columns and does not split Italian decimals on comma.
            'content' => "\xEF\xBB\xBF".'sep=;'."\n".$this->toCsv($rows),
        ];
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function toCsv(array $rows): string
    {
        $lines = [];

        foreach ($rows as $row) {
            $lines[] = implode(';', array_map(
                fn (string $value): string => $this->quoteField($value),
                $row
            ));
        }

        return implode("\n", $lines)."\n";
    }

    private function quoteField(string $value): string
    {
        return '"'.str_replace('"', '""', $value).'"';
    }

    private function formatEuros(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '');
    }
}
