<?php

use App\Enums\DailyReceiptStatus;
use App\Enums\FiscalRegime;
use App\Enums\VatRate;
use App\Models\DailyReceipt;
use App\Models\User;
use App\Services\DailyReceiptCsvExporter;
use App\Services\DailyReceiptWriter;
use App\Settings\CompanySettings;
use App\Support\VatSplit;
use Livewire\Livewire;

it('requires authentication for the receipts index', function () {
    $this->get(route('receipts.index'))->assertRedirect(route('login'));
});

it('renders the receipts index with the local disclaimer', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('receipts.index'))
        ->assertOk()
        ->assertSeeLivewire('pages::receipts.index')
        ->assertSee(__('app.receipts.title'))
        ->assertSee(__('app.receipts.disclaimer_lead'))
        ->assertSee(__('app.receipts.disclaimer_body'))
        ->assertDontSee(__('app.receipts.disclaimer_title'), false);
});

it('creates an RF01 sale and splits VAT from gross with a progressive number', function () {
    $sale = app(DailyReceiptWriter::class)->save(null, [
        'date' => '2026-12-01',
        'status' => 'confirmed',
        'regime' => 'RF01',
        'description' => 'Licenza mensile',
        'vat_rate' => VatRate::R22->value,
        'gross_cents' => 12200,
        'transaction_number' => 'stripe_1',
        'notes' => 'SaaS A',
    ]);

    expect($sale->status)->toBe(DailyReceiptStatus::Confirmed)
        ->and($sale->regime_at_save)->toBe(FiscalRegime::RF01)
        ->and($sale->progressive_year)->toBe(2026)
        ->and($sale->progressive_number)->toBe(1)
        ->and($sale->gross_cents)->toBe(12200)
        ->and($sale->taxable_cents)->toBe(10000)
        ->and($sale->vat_cents)->toBe(2200)
        ->and($sale->transaction_number)->toBe('stripe_1');
});

it('creates RF19 sales without VAT rates', function () {
    $sale = app(DailyReceiptWriter::class)->save(null, [
        'date' => '2026-12-02',
        'status' => 'confirmed',
        'regime' => 'RF19',
        'description' => 'Abbonamento',
        'gross_cents' => 10000,
        'notes' => null,
    ]);

    expect($sale->regime_at_save)->toBe(FiscalRegime::RF19)
        ->and($sale->gross_cents)->toBe(10000)
        ->and($sale->vat_rate)->toBeNull()
        ->and($sale->vat_cents)->toBe(0)
        ->and($sale->progressive_number)->toBe(1);
});

it('assigns sequential progressive numbers even when SaaS transaction numbers collide', function () {
    $first = app(DailyReceiptWriter::class)->save(null, [
        'date' => '2026-12-03',
        'status' => 'confirmed',
        'regime' => 'RF19',
        'gross_cents' => 1000,
        'transaction_number' => 'TX-100',
    ]);

    $second = app(DailyReceiptWriter::class)->save(null, [
        'date' => '2026-12-04',
        'status' => 'confirmed',
        'regime' => 'RF19',
        'gross_cents' => 2000,
        'transaction_number' => 'TX-100',
    ]);

    expect($first->progressive_number)->toBe(1)
        ->and($second->progressive_number)->toBe(2)
        ->and($first->transaction_number)->toBe($second->transaction_number);
});

it('allows multiple sales on the same date', function () {
    app(DailyReceiptWriter::class)->createMany([
        ['date' => '2026-12-05', 'gross_cents' => 1000],
        ['date' => '2026-12-05', 'gross_cents' => 2000],
    ], 'confirmed', 'RF19');

    expect(DailyReceipt::query()->whereDate('date', '2026-12-05')->count())->toBe(2)
        ->and(DailyReceipt::query()->where('progressive_year', 2026)->pluck('progressive_number')->all())
        ->toBe([1, 2]);
});

it('saves multiple RF01 sales from the Livewire form', function () {
    $settings = app(CompanySettings::class);
    $settings->company_fiscal_regime = 'RF01';
    $settings->save();

    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::receipts.form')
        ->set('status', 'confirmed')
        ->set('rows.0.date', '2026-12-10')
        ->set('rows.0.description', 'Licenza mensile')
        ->set('rows.0.vat_rate', VatRate::R22->value)
        ->set('rows.0.gross_euros', '122,00')
        ->set('rows.0.transaction_number', 'saas-a-1')
        ->call('addRow')
        ->set('rows.1.date', '2026-12-10')
        ->set('rows.1.description', 'Abbonamento')
        ->set('rows.1.vat_rate', VatRate::R22->value)
        ->set('rows.1.gross_euros', '61,00')
        ->set('rows.1.transaction_number', 'saas-b-1')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('receipts.index'));

    $sales = DailyReceipt::query()->orderBy('progressive_number')->get();

    expect($sales)->toHaveCount(2)
        ->and($sales[0]->progressive_number)->toBe(1)
        ->and($sales[1]->progressive_number)->toBe(2)
        ->and($sales->sum('gross_cents'))->toBe(18300)
        ->and($sales[0]->regime_at_save)->toBe(FiscalRegime::RF01);
});

it('saves RF19 sales from the Livewire form without VAT columns', function () {
    $settings = app(CompanySettings::class);
    $settings->company_fiscal_regime = 'RF19';
    $settings->save();

    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::receipts.form')
        ->assertSet('regime', 'RF19')
        ->set('status', 'confirmed')
        ->set('rows.0.date', '2026-12-11')
        ->set('rows.0.gross_euros', '100,00')
        ->call('addRow')
        ->set('rows.1.date', '2026-12-11')
        ->set('rows.1.gross_euros', '50,50')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('receipts.index'));

    expect(DailyReceipt::query()->sum('gross_cents'))->toBe(15050)
        ->and(DailyReceipt::query()->count())->toBe(2)
        ->and(DailyReceipt::query()->first()->regime_at_save)->toBe(FiscalRegime::RF19);
});

it('exports one Excel row per sale with the detail columns', function () {
    $first = app(DailyReceiptWriter::class)->save(null, [
        'date' => '2026-12-06',
        'status' => 'confirmed',
        'regime' => 'RF01',
        'description' => 'Licenza mensile',
        'vat_rate' => VatRate::R22->value,
        'gross_cents' => 12200,
        'transaction_number' => 'A-1',
        'notes' => 'nota',
    ]);

    app(DailyReceiptWriter::class)->save(null, [
        'date' => '2026-12-07',
        'status' => 'confirmed',
        'regime' => 'RF19',
        'description' => 'Abbonamento',
        'gross_cents' => 25000,
        'transaction_number' => 'B-1',
    ]);

    DailyReceipt::factory()->draft()->rf19(999)->create([
        'date' => '2026-12-08',
        'progressive_year' => 2026,
        'progressive_number' => 99,
    ]);

    $exporter = app(DailyReceiptCsvExporter::class);
    $split = VatSplit::fromGross(12200, VatRate::R22);

    $export = $exporter->export('2026-12-01', '2026-12-31', status: 'confirmed');
    expect($export['filename'])->toBe('daily-receipts-2026-12-01_2026-12-31.csv')
        ->and($export['content'])->toStartWith("\xEF\xBB\xBF".'sep=;'."\n")
        ->and($export['content'])->toContain('"data";"numero_progressivo";"descrizione";"imponibile";"aliquota";"importo_iva";"totale";"numero_transazione";"note"')
        ->and($export['content'])->toContain(sprintf(
            '"2026-12-06";"%d";"Licenza mensile";"%s";"R22";"%s";"122,00";"A-1";"nota"',
            $first->progressive_number,
            number_format($split['taxable_cents'] / 100, 2, ',', ''),
            number_format($split['vat_cents'] / 100, 2, ',', ''),
        ))
        ->and($export['content'])->toContain('"2026-12-07";"2";"Abbonamento";"";"";"";"250,00";"B-1";""')
        ->and($export['content'])->not->toContain('2026-12-08');

    $allStatuses = $exporter->export('2026-12-01', '2026-12-31');
    expect($allStatuses['content'])->toContain('"2026-12-08";"99"');
});

it('downloads the CSV export for authenticated users', function () {
    $user = User::factory()->create();

    DailyReceipt::factory()->rf19(10000)->create([
        'date' => now()->toDateString(),
        'status' => DailyReceiptStatus::Confirmed,
    ]);

    $this->actingAs($user)
        ->get(route('receipts.export', [
            'from' => now()->startOfMonth()->toDateString(),
            'to' => now()->toDateString(),
        ]))
        ->assertOk()
        ->assertHeader('content-disposition');
});
