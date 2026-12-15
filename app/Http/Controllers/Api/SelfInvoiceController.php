<?php

namespace App\Http\Controllers\Api;

use App\Actions\SaveSelfInvoice;
use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\SelfInvoice;
use App\Support\SelfInvoicePresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SelfInvoiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'status' => ['nullable', 'string', Rule::in(array_column(InvoiceStatus::cases(), 'value'))],
            'document_type' => ['nullable', 'string', Rule::in(['TD17', 'TD18', 'TD19', 'TD28', 'TD29'])],
            'contact_id' => ['nullable', 'integer', 'exists:contacts,id'],
            'search' => ['nullable', 'string', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $year = (int) ($validated['year'] ?? now()->year);
        $limit = (int) ($validated['limit'] ?? 20);

        $invoices = SelfInvoice::query()
            ->with('contact')
            ->where('date', '>=', sprintf('%d-01-01', $year))
            ->where('date', '<', sprintf('%d-01-01', $year + 1))
            ->when(
                isset($validated['status']),
                fn ($builder) => $builder->where('status', $validated['status'])
            )
            ->when(
                isset($validated['document_type']),
                fn ($builder) => $builder->where('document_type', $validated['document_type'])
            )
            ->when(
                isset($validated['contact_id']),
                fn ($builder) => $builder->where('contact_id', $validated['contact_id'])
            )
            ->when(
                filled($validated['search'] ?? null),
                function ($builder) use ($validated): void {
                    $search = trim((string) $validated['search']);
                    $like = '%'.$search.'%';
                    $builder->where(function ($inner) use ($like): void {
                        $inner->where('number', 'like', $like)
                            ->orWhereHas('contact', fn ($contact) => $contact->where('name', 'like', $like));
                    });
                }
            )
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        return response()->json([
            'year' => $year,
            'self_invoices' => $invoices
                ->map(fn (SelfInvoice $invoice): array => SelfInvoicePresenter::header($invoice))
                ->all(),
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $invoice = SelfInvoice::query()
            ->with(['contact', 'lines'])
            ->find($id);

        if ($invoice === null) {
            return response()->json(['message' => 'Self-invoice not found.'], 404);
        }

        return response()->json(SelfInvoicePresenter::detail($invoice));
    }

    public function store(Request $request, SaveSelfInvoice $saveSelfInvoice): JsonResponse
    {
        $validated = $request->validate([
            'contact_id' => ['required', 'integer', 'exists:contacts,id'],
            'date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'document_type' => ['required', 'string', Rule::in(['TD17', 'TD18', 'TD19', 'TD28', 'TD29'])],
            'related_invoice_number' => ['required', 'string', 'max:20'],
            'related_invoice_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.description' => ['required', 'string'],
            'lines.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
            'lines.*.vat_rate' => ['required', 'string'],
            'lines.*.unit_of_measure' => ['nullable', 'string'],
        ]);

        $invoice = $saveSelfInvoice->create($validated);

        return response()->json(SelfInvoicePresenter::created($invoice), 201);
    }
}
