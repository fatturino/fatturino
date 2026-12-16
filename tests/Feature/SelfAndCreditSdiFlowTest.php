<?php

use App\Contracts\SdiProvider;
use App\Enums\InvoiceStatus;
use App\Enums\SdiSubmissionStatus;
use App\Enums\VatRate;
use App\Models\Contact;
use App\Models\CreditNote;
use App\Models\SelfInvoice;
use App\Models\User;
use App\Services\DocumentStorageService;
use App\Settings\CompanySettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    config()->set('sdi.driver', 'openapi_legacy');

    $settings = app(CompanySettings::class);
    $settings->company_name = 'Test Company SRL';
    $settings->company_vat_number = '12345678903';
    $settings->company_tax_code = '12345678903';
    $settings->company_address = 'Via Test 1';
    $settings->company_city = 'Milano';
    $settings->company_postal_code = '20100';
    $settings->company_province = 'MI';
    $settings->company_country = 'IT';
    $settings->company_fiscal_regime = 'RF01';
    $settings->company_sdi_code = '1234567';
    $settings->save();
});

test('self invoice validate xml sets status to xml_validated', function () {
    $user = User::factory()->create();
    $contact = Contact::factory()->create(['country' => 'DE', 'vat_number' => 'DE123456789']);

    $invoice = SelfInvoice::factory()->create([
        'contact_id' => $contact->id,
        'status' => InvoiceStatus::Draft,
        'document_type' => 'TD17',
    ]);

    $invoice->lines()->create([
        'description' => 'Servizio estero',
        'quantity' => 1,
        'unit_price' => 10000,
        'vat_rate' => VatRate::R22->value,
        'total' => 10000,
    ]);
    $invoice->calculateTotals();

    $provider = Mockery::mock(SdiProvider::class);
    $provider->shouldReceive('validateXml')->once()->andReturn(['valid' => true]);
    app()->instance(SdiProvider::class, $provider);

    $response = $this->actingAs($user)->postJson("/self-invoices/{$invoice->id}/validate-xml");

    $response->assertOk()->assertJson([
        'success' => true,
        'document' => [
            'status' => InvoiceStatus::XmlValidated->value,
            'sdi_status' => null,
            'is_sdi_editable' => true,
        ],
    ]);
    expect($invoice->fresh()->status)->toBe(InvoiceStatus::XmlValidated);
});

test('self invoice send stops before the provider when a historical equivalent exists', function () {
    $user = User::factory()->create();
    $contact = Contact::factory()->create(['country' => 'DE', 'vat_number' => 'DE123456789']);
    $reference = ['contact_id' => $contact->id, 'document_type' => 'TD17', 'related_invoice_number' => '3803690D-0033', 'related_invoice_date' => '2026-10-09'];
    $historical = SelfInvoice::factory()->create($reference);
    DB::table('fiscal_documents')->where('id', $historical->id)->update(['self_invoice_duplicate_key' => null]);
    $invoice = SelfInvoice::factory()->create([...$reference, 'status' => InvoiceStatus::XmlValidated]);
    $invoice->lines()->create([
        'description' => 'Servizio estero',
        'quantity' => 1,
        'unit_price' => 10000,
        'vat_rate' => VatRate::R22->value,
        'total' => 10000,
    ]);

    $provider = Mockery::mock(SdiProvider::class);
    $provider->shouldNotReceive('sendInvoice');
    app()->instance(SdiProvider::class, $provider);

    $this->actingAs($user)->postJson("/self-invoices/{$invoice->id}/send-sdi")
        ->assertUnprocessable()
        ->assertJsonPath('errors.invoice.0', 'La fattura del fornitore 3803690D-0033 del 2026-10-09 risulta già associata a un\'altra autofattura.');
});

test('self invoice validate xml regenerates snapshot with updated supplier data', function () {
    $user = User::factory()->create();
    $contact = Contact::factory()->create([
        'name' => 'Fornitore Originale GmbH',
        'country' => 'DE',
        'vat_number' => 'DE123456789',
    ]);

    $invoice = SelfInvoice::factory()->create([
        'contact_id' => $contact->id,
        'status' => InvoiceStatus::Draft,
        'document_type' => 'TD17',
    ]);

    $invoice->lines()->create([
        'description' => 'Servizio estero',
        'quantity' => 1,
        'unit_price' => 10000,
        'vat_rate' => VatRate::R22->value,
        'total' => 10000,
    ]);
    $invoice->calculateTotals();

    $provider = Mockery::mock(SdiProvider::class);
    $provider->shouldReceive('validateXml')
        ->twice()
        ->andReturn(['valid' => true]);
    app()->instance(SdiProvider::class, $provider);

    $this->actingAs($user)->postJson("/self-invoices/{$invoice->id}/validate-xml")->assertOk();

    $invoice->refresh();
    $originalPath = $invoice->xml_path;
    $originalXml = app(DocumentStorageService::class)->getXml($originalPath);

    expect($originalXml)->toContain('Fornitore Originale GmbH')
        ->and($invoice->status)->toBe(InvoiceStatus::XmlValidated);

    $contact->update(['name' => 'Fornitore Aggiornato GmbH']);

    $response = $this->actingAs($user)->postJson("/self-invoices/{$invoice->id}/validate-xml");

    $response->assertOk()->assertJson([
        'success' => true,
        'message' => 'XML rigenerato e validato con successo.',
        'document' => [
            'status' => InvoiceStatus::XmlValidated->value,
            'is_sdi_editable' => true,
        ],
    ]);

    $invoice->refresh();
    $regeneratedXml = app(DocumentStorageService::class)->getXml($invoice->xml_path);

    expect($invoice->status)->toBe(InvoiceStatus::XmlValidated)
        ->and($invoice->xml_path)->toBe($originalPath)
        ->and($regeneratedXml)->toContain('Fornitore Aggiornato GmbH')
        ->and($regeneratedXml)->not->toContain('Fornitore Originale GmbH');
});

test('credit note validate xml sets status to xml_validated', function () {
    $user = User::factory()->create();
    $contact = Contact::factory()->create(['country' => 'IT', 'sdi_code' => '1234567']);

    $creditNote = CreditNote::factory()->create([
        'contact_id' => $contact->id,
        'status' => InvoiceStatus::Draft,
    ]);

    $creditNote->lines()->create([
        'description' => 'Rettifica',
        'quantity' => 1,
        'unit_price' => 10000,
        'vat_rate' => VatRate::R22->value,
        'total' => 10000,
    ]);
    $creditNote->calculateTotals();

    $provider = Mockery::mock(SdiProvider::class);
    $provider->shouldReceive('validateXml')->once()->andReturn(['valid' => true]);
    app()->instance(SdiProvider::class, $provider);

    $response = $this->actingAs($user)->postJson("/credit-notes/{$creditNote->id}/validate-xml");

    $response->assertOk()->assertJson([
        'success' => true,
        'document' => [
            'status' => InvoiceStatus::XmlValidated->value,
            'sdi_status' => null,
            'is_sdi_editable' => true,
        ],
    ]);
    expect($creditNote->fresh()->status)->toBe(InvoiceStatus::XmlValidated);
});

test('self invoices and credit notes use the durable SDI submission workflow', function (string $modelClass, string $routePrefix, array $attributes) {
    $user = User::factory()->create();
    $contact = Contact::factory()->create(['country' => 'IT', 'sdi_code' => '1234567']);
    $document = $modelClass::factory()->create(array_merge([
        'contact_id' => $contact->id,
        'status' => InvoiceStatus::XmlValidated,
    ], $attributes));
    $document->lines()->create([
        'description' => 'Documento SDI',
        'quantity' => 1,
        'unit_price' => 10000,
        'vat_rate' => VatRate::R22->value,
        'total' => 10000,
    ]);
    $document->calculateTotals();

    $provider = Mockery::mock(SdiProvider::class);
    $provider->shouldReceive('sendInvoice')->once()->andReturn([
        'success' => true,
        'uuid' => 'uuid-'.$routePrefix,
        'file_id' => 'file-'.$routePrefix,
        'message' => 'Accettata dal provider',
    ]);
    app()->instance(SdiProvider::class, $provider);

    $this->actingAs($user)->postJson("/{$routePrefix}/{$document->id}/send-sdi")
        ->assertOk()
        ->assertJsonPath('message', 'Invio allo SDI accodato.')
        ->assertJsonPath('document.status', InvoiceStatus::XmlValidated->value);

    expect($document->fresh()->status)->toBe(InvoiceStatus::Sent);

    $this->assertDatabaseHas('sdi_outbound_submissions', [
        'fiscal_document_id' => $document->id,
        'status' => SdiSubmissionStatus::Completed->value,
        'active_document_lock' => null,
    ]);
})->with([
    'self invoice' => [SelfInvoice::class, 'self-invoices', ['document_type' => 'TD17']],
    'credit note' => [CreditNote::class, 'credit-notes', []],
]);

afterEach(function () {
    Mockery::close();
});
