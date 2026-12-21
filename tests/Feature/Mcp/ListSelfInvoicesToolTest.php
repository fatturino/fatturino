<?php

use App\Enums\ApiAbility;
use App\Enums\InvoiceStatus;
use App\Mcp\Servers\FatturinoServer;
use App\Mcp\Tools\ListSelfInvoicesTool;
use App\Models\Contact;
use App\Models\SelfInvoice;
use App\Models\User;

it('lists self invoices for the current year', function () {
    $user = User::factory()->create();
    mcpActingAs($user, [ApiAbility::SelfInvoicesRead]);
    $contact = Contact::factory()->create(['name' => 'Fornitore Lista']);

    $current = SelfInvoice::factory()->create([
        'contact_id' => $contact->id,
        'number' => 'AF-CURRENT-1',
        'date' => now()->startOfYear()->addMonth(),
        'status' => InvoiceStatus::Draft,
        'document_type' => 'TD17',
        'total_net' => 10000,
        'total_vat' => 2200,
        'total_gross' => 12200,
    ]);

    SelfInvoice::factory()->create([
        'contact_id' => $contact->id,
        'number' => 'AF-OLD-1',
        'date' => now()->subYear()->startOfYear()->addMonth(),
        'status' => InvoiceStatus::Draft,
    ]);

    FatturinoServer::actingAs($user)->tool(ListSelfInvoicesTool::class, [])
        ->assertOk()
        ->assertSee('AF-CURRENT-1')
        ->assertDontSee('AF-OLD-1')
        ->assertStructuredContentPaths([
            'year' => now()->year,
            'self_invoices.0.id' => $current->id,
            'self_invoices.0.total_net' => fn ($value) => (float) $value === 100.0,
            'self_invoices.0.total_gross' => fn ($value) => (float) $value === 122.0,
            'self_invoices.0.contact_name' => 'Fornitore Lista',
        ]);
});

it('filters self invoices by status and search', function () {
    $user = User::factory()->create();
    mcpActingAs($user, [ApiAbility::SelfInvoicesRead]);
    $contact = Contact::factory()->create(['name' => 'Acme Search']);

    SelfInvoice::factory()->create([
        'contact_id' => $contact->id,
        'number' => 'AF-DRAFT-9',
        'date' => now(),
        'status' => InvoiceStatus::Draft,
    ]);

    SelfInvoice::factory()->create([
        'contact_id' => $contact->id,
        'number' => 'AF-SENT-9',
        'date' => now(),
        'status' => InvoiceStatus::Sent,
    ]);

    FatturinoServer::actingAs($user)->tool(ListSelfInvoicesTool::class, [
        'status' => 'draft',
        'search' => 'AF-DRAFT',
    ])
        ->assertOk()
        ->assertSee('AF-DRAFT-9')
        ->assertDontSee('AF-SENT-9');
});

it('respects the limit parameter', function () {
    $user = User::factory()->create();
    mcpActingAs($user, [ApiAbility::SelfInvoicesRead]);
    $contact = Contact::factory()->create();

    SelfInvoice::factory()->count(3)->create([
        'contact_id' => $contact->id,
        'date' => now(),
    ]);

    FatturinoServer::actingAs($user)->tool(ListSelfInvoicesTool::class, [
        'limit' => 2,
    ])
        ->assertOk()
        ->assertStructuredContentCount(2, 'self_invoices');
});

it('requires authentication for list_self_invoices', function () {
    FatturinoServer::tool(ListSelfInvoicesTool::class, [])
        ->assertHasErrors(['Authentication required.']);
});
