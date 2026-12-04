<?php

use App\Models\Contact;
use App\Models\EiInboundLog;
use App\Models\EiOutboundLog;
use App\Models\FiscalDocument;
use App\Models\Payment;
use App\Models\SdiOutboundSubmission;
use App\Models\User;
use App\Settings\CompanySettings;
use App\Settings\InvoiceSettings;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Support\Carbon;

it('seeds a local development dataset with fiscal and UI scenarios', function () {
    Carbon::setTestNow('2026-10-02 10:00:00');

    $this->seed(DevelopmentSeeder::class);

    expect(User::query()->where('email', 'utente@fatturino.it')->where('is_admin', true)->exists())->toBeTrue()
        ->and(Contact::query()->count())->toBe(8)
        ->and(FiscalDocument::query()->where('type', 'sales')->count())->toBeGreaterThanOrEqual(14)
        ->and(FiscalDocument::query()->where('type', 'purchase')->count())->toBe(4)
        ->and(FiscalDocument::query()->where('type', 'self_invoice')->count())->toBe(3)
        ->and(FiscalDocument::query()->where('type', 'proforma')->count())->toBe(3)
        ->and(FiscalDocument::query()->where('type', 'credit_note')->count())->toBe(2)
        ->and(FiscalDocument::query()->where('status', 'draft')->count())->toBeGreaterThanOrEqual(2)
        ->and(FiscalDocument::query()->where('status', 'xml_validated')->count())->toBe(1)
        ->and(FiscalDocument::query()->where('withholding_tax_enabled', true)->count())->toBeGreaterThanOrEqual(3)
        ->and(FiscalDocument::query()->where('stamp_duty_applied', true)->count())->toBe(1)
        ->and(FiscalDocument::query()->where('fund_enabled', true)->count())->toBe(1)
        ->and(FiscalDocument::query()->where('split_payment', true)->count())->toBe(1)
        ->and(FiscalDocument::query()->where('sdi_status', 'delivered')->count())->toBeGreaterThanOrEqual(1)
        ->and(FiscalDocument::query()->where('sdi_status', 'rejected')->count())->toBe(1)
        ->and(FiscalDocument::query()->where('payment_status', 'overdue')->count())->toBeGreaterThanOrEqual(2)
        ->and(FiscalDocument::query()->where('payment_status', 'paid')->count())->toBeGreaterThanOrEqual(3)
        ->and(Payment::query()->count())->toBeGreaterThanOrEqual(7)
        ->and(EiOutboundLog::query()->count())->toBeGreaterThanOrEqual(3)
        ->and(SdiOutboundSubmission::query()->count())->toBeGreaterThanOrEqual(3)
        ->and(EiInboundLog::query()->count())->toBe(1);

    $company = app(CompanySettings::class);
    $invoice = app(InvoiceSettings::class);

    expect($company->company_name)->toBe('Studio Dev Fatturino S.r.l.')
        ->and($company->company_vat_number)->toBe('IT12345678903')
        ->and($invoice->default_sequence_sales)->not->toBeNull()
        ->and($invoice->default_sequence_proforma)->not->toBeNull()
        ->and($invoice->default_sequence_self_invoice)->not->toBeNull()
        ->and($invoice->default_sequence_credit_notes)->not->toBeNull();

    Carbon::setTestNow();
});

it('replaces the development operational dataset when seeded again', function () {
    Carbon::setTestNow('2026-10-02 10:00:00');

    $this->seed(DevelopmentSeeder::class);
    $firstDocumentCount = FiscalDocument::query()->count();
    $firstContactCount = Contact::query()->count();
    $firstPaymentCount = Payment::query()->count();

    $this->seed(DevelopmentSeeder::class);

    expect(FiscalDocument::query()->count())->toBe($firstDocumentCount)
        ->and(Contact::query()->count())->toBe($firstContactCount)
        ->and(Payment::query()->count())->toBe($firstPaymentCount)
        ->and(Payment::query()->whereDoesntHave('fiscalDocument')->count())->toBe(0)
        ->and(User::query()->where('email', 'utente@fatturino.it')->count())->toBe(1);

    Carbon::setTestNow();
});
