<?php

use App\Enums\SdiStatus;
use App\Models\Contact;
use App\Models\SdiOutboundSubmission;
use App\Models\SelfInvoice;
use App\Models\Sequence;
use App\Models\User;
use Livewire\Livewire;

function validSelfInvoiceLine(string $description = 'Servizio estero'): array
{
    return ['key' => (string) str()->uuid(), 'description' => $description, 'quantity' => '1', 'unit_of_measure' => '', 'unit_price' => '100.00', 'vat_rate' => 'R22', 'details_enabled' => false];
}

it('renders and creates a self invoice through the Livewire form', function () {
    $user = User::factory()->create();
    $contact = Contact::factory()->create();
    $sequence = Sequence::factory()->create(['type' => 'self_invoice']);

    $this->actingAs($user)->get(route('self-invoices.create'))
        ->assertOk()
        ->assertSeeLivewire('pages::documents.self-invoice.form');

    Livewire::test('pages::documents.self-invoice.form')
        ->set('contact_id', $contact->id)
        ->set('related_invoice_number', 'SUP-001')
        ->set('related_invoice_date', '2026-06-05')
        ->set('lines', [validSelfInvoiceLine()])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('self-invoices.index'));

    $this->assertDatabaseHas('fiscal_documents', ['type' => 'self_invoice', 'sequence_id' => $sequence->id, 'number' => '1', 'total_gross' => 12200]);
});

it('renders the self invoice as a document editor with linked invoice references', function () {
    $user = User::factory()->create();
    Sequence::factory()->create(['type' => 'self_invoice']);

    $this->actingAs($user);

    Livewire::test('pages::documents.self-invoice.form')
        ->assertSee(__('app.documents.form.self_invoice.section_title'))
        ->assertSee(__('app.self_invoices.document_type'))
        ->assertSee(__('app.documents.form.self_invoice.related_section_title'))
        ->assertSee(__('app.documents.form.self_invoice.related_both_required'))
        ->assertSee(__('app.documents.form.self_invoice.related_number'))
        ->assertSee(__('app.documents.form.self_invoice.related_date'))
        ->assertSee(__('app.documents.form.tab_notes'))
        ->call('toggleLineDetails', 0)
        ->assertSee(__('app.documents.form.unit_of_measure'));
});

it('updates an editable self invoice without changing its sequence', function () {
    $user = User::factory()->create();
    $contact = Contact::factory()->create();
    $sequence = Sequence::factory()->create(['type' => 'self_invoice']);
    $invoice = SelfInvoice::factory()->create(['contact_id' => $contact->id, 'sequence_id' => $sequence->id, 'date' => now()->toDateString()]);

    $this->actingAs($user);
    Livewire::test('pages::documents.self-invoice.form', ['selfInvoice' => $invoice])
        ->set('related_invoice_number', 'SUP-002')
        ->set('related_invoice_date', '2026-06-05')
        ->set('lines', [validSelfInvoiceLine('Versione aggiornata')])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('self-invoices.index'));

    expect($invoice->fresh()->sequence_id)->toBe($sequence->id)
        ->and($invoice->fresh()->lines()->sole()->description)->toBe('Versione aggiornata');
});

it('requires the number of the related invoice before saving', function () {
    $contact = Contact::factory()->create();
    Sequence::factory()->create(['type' => 'self_invoice']);

    Livewire::test('pages::documents.self-invoice.form')
        ->set('contact_id', $contact->id)
        ->set('related_invoice_date', '2026-06-05')
        ->set('lines', [validSelfInvoiceLine()])
        ->call('save')
        ->assertHasErrors(['related_invoice_number' => 'required']);
});

it('requires the date of the related invoice before saving', function () {
    $contact = Contact::factory()->create();
    Sequence::factory()->create(['type' => 'self_invoice']);

    Livewire::test('pages::documents.self-invoice.form')
        ->set('contact_id', $contact->id)
        ->set('related_invoice_number', 'SUP-001')
        ->set('lines', [validSelfInvoiceLine()])
        ->call('save')
        ->assertHasErrors(['related_invoice_date' => 'required']);
});

it('renders SDI-locked self invoices as read-only', function () {
    $user = User::factory()->create();
    $invoice = SelfInvoice::factory()->create(['sdi_status' => SdiStatus::Delivered, 'date' => now()->toDateString()]);

    $this->actingAs($user);
    Livewire::test('pages::documents.self-invoice.form', ['selfInvoice' => $invoice])
        ->assertSee('Questa autofattura non è più modificabile.')
        ->assertDontSee('Aggiorna autofattura');
});

it('renders a reversal draft as read-only with its source document context', function () {
    $user = User::factory()->create();
    $source = SelfInvoice::factory()->create([
        'number' => 'AUTO-42',
        'date' => '2026-10-28',
    ]);
    $reversal = SelfInvoice::factory()->create([
        'reversal_of_id' => $source->id,
        'date' => now()->toDateString(),
    ]);

    $this->actingAs($user);

    Livewire::test('pages::documents.self-invoice.form', ['selfInvoice' => $reversal])
        ->assertSee('Questa è la bozza di storno dell’autofattura AUTO-42 del 28/10/2026.')
        ->assertSee('Questa autofattura non è più modificabile.')
        ->assertDontSee('Aggiorna autofattura');
});

it('shows an SDI verification warning for an uncertain self invoice submission', function () {
    $user = User::factory()->create();
    $invoice = SelfInvoice::factory()->create(['date' => now()->toDateString()]);
    SdiOutboundSubmission::create([
        'fiscal_document_id' => $invoice->id,
        'idempotency_key' => 'self-form-sdi-submission-'.$invoice->id,
        'provider' => 'openapi_v1',
        'status' => 'outcome_unknown',
        'active_document_lock' => (string) $invoice->id,
        'xml_sha256' => hash('sha256', 'self-form-sdi-submission-'.$invoice->id),
        'business_fingerprint' => hash('sha256', 'self-form-business-'.$invoice->id),
    ]);
    $invoice = SelfInvoice::query()->findOrFail($invoice->id);

    $this->actingAs($user);

    Livewire::test('pages::documents.self-invoice.form', ['selfInvoice' => $invoice])
        ->assertSee('Invio SDI da verificare')
        ->assertSee('Non reinviare il documento.');
});
