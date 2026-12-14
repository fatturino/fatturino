<?php

namespace App\Http\Controllers;

use App\Services\DailyReceiptCsvExporter;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DailyReceiptExportController extends Controller
{
    public function __invoke(Request $request, DailyReceiptCsvExporter $exporter): StreamedResponse
    {
        $validated = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'status' => ['sometimes', 'nullable', 'string', Rule::in(['draft', 'confirmed'])],
        ]);

        $export = $exporter->export(
            from: $validated['from'],
            to: $validated['to'],
            status: $validated['status'] ?? null,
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
