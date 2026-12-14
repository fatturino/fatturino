<?php

namespace App\Http\Controllers;

use App\Enums\FiscalRegime;
use App\Services\DailyReceiptCsvExporter;
use App\Settings\CompanySettings;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DailyReceiptExportController extends Controller
{
    public function __invoke(Request $request, DailyReceiptCsvExporter $exporter): StreamedResponse
    {
        $validated = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'include_drafts' => ['sometimes', 'boolean'],
        ]);

        $regime = FiscalRegime::tryFrom(app(CompanySettings::class)->company_fiscal_regime)
            ?? FiscalRegime::RF01;
        if (! in_array($regime, [FiscalRegime::RF01, FiscalRegime::RF19], true)) {
            $regime = FiscalRegime::RF01;
        }

        $export = $exporter->export(
            from: $validated['from'],
            to: $validated['to'],
            formatRegime: $regime,
            includeDrafts: $request->boolean('include_drafts'),
        );

        return response()->streamDownload(
            function () use ($export): void {
                echo $export['content'];
            },
            $export['filename'],
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]
        );
    }
}
