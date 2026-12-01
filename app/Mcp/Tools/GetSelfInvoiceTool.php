<?php

namespace App\Mcp\Tools;

use App\Mcp\Support\SelfInvoiceMcpPresenter;
use App\Models\SelfInvoice;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Get one self-invoice (autofattura) by id, including line items. Amounts (totals and unit_price) are in euros.')]
class GetSelfInvoiceTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        if ($request->user() === null) {
            return Response::error('Authentication required.');
        }

        try {
            $validated = $request->validate([
                'id' => ['required', 'integer'],
            ]);
        } catch (ValidationException $exception) {
            return Response::error(collect($exception->errors())->flatten()->implode(' '));
        }

        $invoice = SelfInvoice::query()
            ->with(['contact', 'lines'])
            ->find($validated['id']);

        if ($invoice === null) {
            return Response::error('Self-invoice not found.');
        }

        return Response::structured(SelfInvoiceMcpPresenter::detail($invoice));
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()
                ->description('Self-invoice id from list_self_invoices.')
                ->required(),
        ];
    }
}
