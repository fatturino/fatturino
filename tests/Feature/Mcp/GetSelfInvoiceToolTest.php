<?php

use App\Enums\ApiAbility;
use App\Enums\InvoiceStatus;
use App\Mcp\Servers\FatturinoServer;
use App\Mcp\Tools\GetSelfInvoiceTool;
use App\Models\Contact;
use App\Models\SelfInvoice;
use App\Models\User;

it('returns self invoice detail with lines in euros', function () {
    $user = User::factory()->create();
    mcpActingAs($user, [ApiAbility::SelfInvoicesRead]);
    $contact = Contact::factory()->create(['name' => 'Fornitore Dettaglio']);

    $invoice = SelfInvoice::factory()->create([
        'contact_id' => $contact->id,
        'number' => 'AF-DETAIL-1',
        'date' => now(),
        'status' => InvoiceStatus::Draft,
        'document_type' => 'TD18',
        'notes' => 'Nota MCP',
        'related_invoice_number' => 'FOR-99',
        'related_invoice_date' => now()->subDay(),
        'total_net' => 5000,
        'total_vat' => 1100,
        'total_gross' => 6100,
    ]);

    $invoice->lines()->create([
        'description' => 'Beni UE',
        'quantity' => 2,
        'unit_price' => 2500,
        'vat_rate' => 'R22',
        'unit_of_measure' => 'pz',
        'total' => 5000,
    ]);

    FatturinoServer::actingAs($user)->tool(GetSelfInvoiceTool::class, [
        'id' => $invoice->id,
    ])
        ->assertOk()
        ->assertStructuredContentPaths([
            'id' => $invoice->id,
            'number' => 'AF-DETAIL-1',
            'document_type' => 'TD18',
            'contact_name' => 'Fornitore Dettaglio',
            'notes' => 'Nota MCP',
            'total_net' => fn ($value) => (float) $value === 50.0,
            'total_gross' => fn ($value) => (float) $value === 61.0,
            'lines.0.description' => 'Beni UE',
            'lines.0.quantity' => fn ($value) => (float) $value === 2.0,
            'lines.0.unit_price' => fn ($value) => (float) $value === 25.0,
            'lines.0.vat_rate' => 'R22',
            'lines.0.unit_of_measure' => 'pz',
        ]);
});

it('returns a tool error when self invoice is missing', function () {
    $user = User::factory()->create();
    mcpActingAs($user, [ApiAbility::SelfInvoicesRead]);

    FatturinoServer::actingAs($user)->tool(GetSelfInvoiceTool::class, [
        'id' => 999999,
    ])->assertHasErrors(['Self-invoice not found.']);
});

it('requires authentication for get_self_invoice', function () {
    FatturinoServer::tool(GetSelfInvoiceTool::class, [
        'id' => 1,
    ])->assertHasErrors(['Authentication required.']);
});
