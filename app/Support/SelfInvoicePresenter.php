<?php

namespace App\Support;

use App\Models\FiscalDocument;
use App\Models\FiscalDocumentLine;
use App\Models\SelfInvoice;

class SelfInvoicePresenter
{
    /** @return array<string, mixed> */
    public static function header(SelfInvoice|FiscalDocument $invoice): array
    {
        $status = $invoice->status;
        $sdiStatus = $invoice->sdi_status;

        return [
            'id' => $invoice->id,
            'number' => $invoice->number,
            'status' => $status instanceof \BackedEnum ? $status->value : (string) $status,
            'document_type' => $invoice->document_type,
            'date' => $invoice->date?->toDateString(),
            'contact_id' => $invoice->contact_id,
            'contact_name' => $invoice->contact?->name,
            'related_invoice_number' => $invoice->related_invoice_number,
            'related_invoice_date' => $invoice->related_invoice_date?->toDateString(),
            'total_net' => self::centsToEuros($invoice->total_net),
            'total_vat' => self::centsToEuros($invoice->total_vat),
            'total_gross' => self::centsToEuros($invoice->total_gross),
            'sdi_status' => $sdiStatus instanceof \BackedEnum
                ? $sdiStatus->value
                : ($sdiStatus !== null ? (string) $sdiStatus : null),
        ];
    }

    /** @return array<string, mixed> */
    public static function detail(SelfInvoice $invoice): array
    {
        return [
            ...self::header($invoice),
            'notes' => $invoice->notes,
            'lines' => $invoice->lines
                ->map(fn (FiscalDocumentLine $line): array => self::line($line))
                ->values()
                ->all(),
        ];
    }

    /** @return array<string, mixed> */
    public static function line(FiscalDocumentLine $line): array
    {
        return [
            'description' => $line->description,
            'quantity' => (float) $line->quantity,
            'unit_price' => self::centsToEuros($line->unit_price),
            'vat_rate' => $line->vatRateValue(),
            'unit_of_measure' => $line->unit_of_measure,
        ];
    }

    /** @return array<string, mixed> */
    public static function created(FiscalDocument $invoice): array
    {
        return [
            'id' => $invoice->id,
            'number' => $invoice->number,
            'status' => $invoice->status?->value ?? (string) $invoice->status,
            'type' => $invoice->type,
            'document_type' => $invoice->document_type,
            'date' => $invoice->date?->toDateString(),
            'contact_id' => $invoice->contact_id,
            'related_invoice_number' => $invoice->related_invoice_number,
            'related_invoice_date' => $invoice->related_invoice_date?->toDateString(),
            'total_net' => self::centsToEuros($invoice->total_net),
            'total_vat' => self::centsToEuros($invoice->total_vat),
            'total_gross' => self::centsToEuros($invoice->total_gross),
            'sdi_sent' => false,
        ];
    }

    public static function centsToEuros(int|float|null $cents): float
    {
        return round(((int) ($cents ?? 0)) / 100, 2);
    }
}
