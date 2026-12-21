<?php

use App\Enums\ApiAbility;
use App\Enums\InvoiceStatus;
use App\Jobs\SendDocumentToSdiJob;
use App\Models\Contact;
use App\Models\SelfInvoice;
use App\Models\Sequence;
use App\Models\User;
use App\Settings\InvoiceSettings;
use Illuminate\Support\Facades\Queue;

it('lists self invoices with a bearer api key that has self-invoices:read', function () {
    $user = User::factory()->create();
    $contact = Contact::factory()->create(['name' => 'Fornitore Lista API']);
    $current = SelfInvoice::factory()->create([
        'contact_id' => $contact->id,
        'number' => 'AF-API-1',
        'date' => now()->startOfYear()->addMonth(),
        'status' => InvoiceStatus::Draft,
        'document_type' => 'TD17',
        'total_net' => 10000,
        'total_vat' => 2200,
        'total_gross' => 12200,
    ]);
    SelfInvoice::factory()->create([
        'contact_id' => $contact->id,
        'number' => 'AF-OLD-API',
        'date' => now()->subYear()->startOfYear()->addMonth(),
        'status' => InvoiceStatus::Draft,
    ]);
    $token = $user->createApiToken('self', [ApiAbility::SelfInvoicesRead->value]);

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/self-invoices')
        ->assertOk()
        ->assertJsonPath('year', now()->year)
        ->assertJsonPath('self_invoices.0.id', $current->id)
        ->assertJsonPath('self_invoices.0.total_net', 100)
        ->assertJsonPath('self_invoices.0.contact_name', 'Fornitore Lista API')
        ->assertJsonMissing(['number' => 'AF-OLD-API']);
});

it('rejects self invoice list when the api key lacks self-invoices:read', function () {
    $user = User::factory()->create();
    $token = $user->createApiToken('write-only', [ApiAbility::SelfInvoicesWrite->value]);

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/self-invoices')
        ->assertForbidden();
});

it('shows a self invoice detail with lines', function () {
    $user = User::factory()->create();
    $contact = Contact::factory()->create(['name' => 'Detail Supplier']);
    $invoice = SelfInvoice::factory()->create([
        'contact_id' => $contact->id,
        'number' => 'AF-DETAIL-1',
        'date' => now()->toDateString(),
        'status' => InvoiceStatus::Draft,
        'total_net' => 5000,
        'total_vat' => 1100,
        'total_gross' => 6100,
        'notes' => 'Note API',
    ]);
    $invoice->lines()->create([
        'description' => 'Riga detail',
        'quantity' => 1,
        'unit_price' => 5000,
        'vat_rate' => 'R22',
        'total' => 5000,
    ]);
    $token = $user->createApiToken('self', [ApiAbility::SelfInvoicesRead->value]);

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/self-invoices/'.$invoice->id)
        ->assertOk()
        ->assertJsonPath('id', $invoice->id)
        ->assertJsonPath('notes', 'Note API')
        ->assertJsonPath('total_net', 50)
        ->assertJsonPath('lines.0.description', 'Riga detail')
        ->assertJsonPath('lines.0.unit_price', 50);
});

it('returns 404 for a missing self invoice', function () {
    $user = User::factory()->create();
    $token = $user->createApiToken('self', [ApiAbility::SelfInvoicesRead->value]);

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/self-invoices/999999')
        ->assertNotFound()
        ->assertJsonPath('message', 'Self-invoice not found.');
});

it('creates a draft self invoice with a bearer api key that has self-invoices:write', function () {
    Queue::fake();

    $user = User::factory()->create();
    $contact = Contact::factory()->create(['name' => 'Fornitore Create API']);
    $sequence = Sequence::factory()->selfInvoice()->create();
    $settings = app(InvoiceSettings::class);
    $settings->default_sequence_self_invoice = $sequence->id;
    $settings->save();
    $token = $user->createApiToken('self', [ApiAbility::SelfInvoicesWrite->value]);

    $this->withToken($token->plainTextToken)
        ->postJson('/api/v1/self-invoices', [
            'contact_id' => $contact->id,
            'date' => now()->toDateString(),
            'document_type' => 'TD17',
            'related_invoice_number' => 'FOR-API-1',
            'related_invoice_date' => now()->subDay()->toDateString(),
            'notes' => 'Creata via API',
            'lines' => [[
                'description' => 'Servizio',
                'quantity' => 1,
                'unit_price' => 100,
                'vat_rate' => 'R22',
            ]],
        ])
        ->assertCreated()
        ->assertJsonPath('status', 'draft')
        ->assertJsonPath('type', 'self_invoice')
        ->assertJsonPath('document_type', 'TD17')
        ->assertJsonPath('sdi_sent', false)
        ->assertJsonPath('contact_id', $contact->id)
        ->assertJsonPath('total_net', 100);

    $invoice = SelfInvoice::query()->first();
    expect($invoice)->not->toBeNull()
        ->and($invoice->status)->toBe(InvoiceStatus::Draft)
        ->and($invoice->related_invoice_number)->toBe('FOR-API-1');

    Queue::assertNothingPushed();
    Queue::assertNotPushed(SendDocumentToSdiJob::class);
});

it('rejects self invoice create when the api key lacks self-invoices:write', function () {
    $user = User::factory()->create();
    $contact = Contact::factory()->create();
    $token = $user->createApiToken('read-only', [ApiAbility::SelfInvoicesRead->value]);

    $this->withToken($token->plainTextToken)
        ->postJson('/api/v1/self-invoices', [
            'contact_id' => $contact->id,
            'date' => now()->toDateString(),
            'document_type' => 'TD17',
            'related_invoice_number' => 'FOR-X',
            'related_invoice_date' => now()->toDateString(),
            'lines' => [[
                'description' => 'Servizio',
                'quantity' => 1,
                'unit_price' => 10,
                'vat_rate' => 'R22',
            ]],
        ])
        ->assertForbidden();

    expect(SelfInvoice::query()->count())->toBe(0);
});

it('requires authentication for self invoice create', function () {
    $this->postJson('/api/v1/self-invoices', [])
        ->assertUnauthorized();
});

it('allows session auth without a personal access token for self invoice list', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/api/v1/self-invoices')
        ->assertOk()
        ->assertJsonPath('year', now()->year)
        ->assertJsonPath('self_invoices', []);
});
