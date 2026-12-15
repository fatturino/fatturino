<?php

namespace App\Mcp\Tools;

use App\Enums\ApiAbility;
use App\Enums\InvoiceStatus;
use App\Mcp\Concerns\RequiresMcpAbility;
use App\Models\SelfInvoice;
use App\Support\SelfInvoicePresenter;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('List self-invoices (autofatture). Filter by year, status, document_type, contact_id, or search (number / contact name). Amounts are in euros. Does not include line items — use get_self_invoice for detail.')]
class ListSelfInvoicesTool extends Tool
{
    use RequiresMcpAbility;

    public function handle(Request $request): Response|ResponseFactory
    {
        if ($denied = $this->ensureMcpAbility($request, ApiAbility::SelfInvoicesRead)) {
            return $denied;
        }

        try {
            $validated = $request->validate([
                'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
                'status' => ['nullable', 'string', Rule::in(array_column(InvoiceStatus::cases(), 'value'))],
                'document_type' => ['nullable', 'string', Rule::in(['TD17', 'TD18', 'TD19', 'TD28', 'TD29'])],
                'contact_id' => ['nullable', 'integer', 'exists:contacts,id'],
                'search' => ['nullable', 'string', 'max:100'],
                'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
            ]);
        } catch (ValidationException $exception) {
            return Response::error(collect($exception->errors())->flatten()->implode(' '));
        }

        $year = (int) ($validated['year'] ?? now()->year);
        $limit = (int) ($validated['limit'] ?? 20);

        $query = SelfInvoice::query()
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
            ->limit($limit);

        $invoices = $query->get();

        return Response::structured([
            'year' => $year,
            'self_invoices' => $invoices
                ->map(fn (SelfInvoice $invoice): array => SelfInvoicePresenter::header($invoice))
                ->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'year' => $schema->integer()
                ->description('Fiscal year filter (default: current year).'),
            'status' => $schema->string()
                ->description('Optional status filter.')
                ->enum(['draft', 'generated', 'xml_validated', 'sent']),
            'document_type' => $schema->string()
                ->description('Optional FatturaPA type filter.')
                ->enum(['TD17', 'TD18', 'TD19', 'TD28', 'TD29']),
            'contact_id' => $schema->integer()
                ->description('Optional supplier contact id filter.'),
            'search' => $schema->string()
                ->description('Optional search on document number or contact name.'),
            'limit' => $schema->integer()
                ->description('Maximum number of results (1-50, default 20).'),
        ];
    }
}
