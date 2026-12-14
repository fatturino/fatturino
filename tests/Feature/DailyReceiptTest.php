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

it('creates an RF01 day from sale lines and splits VAT from gross', function () {
    $day = app(DailyReceiptWriter::class)->save(null, [
        'date' => '2026-12-01',
        'status' => 'confirmed',
        'regime' => 'RF01',
        'notes' => 'Chiusura cassa',
        'lines' => [
            [
                'description' => 'Caffè',
                'vat_rate' => VatRate::R22->value,
                'gross_cents' => 12200,
            ],
            [
                'description' => 'Pane',
                'vat_rate' => VatRate::R10->value,
                'gross_cents' => 5500,
            ],
        ],
    ]);

    expect($day->status)->toBe(DailyReceiptStatus::Confirmed)
        ->and($day->regime_at_save)->toBe(FiscalRegime::RF01)
        ->and($day->total_cents)->toBe(17700)
        ->and($day->lines)->toHaveCount(2)
        ->and($day->lines[0]->taxable_cents)->toBe(10000)
        ->and($day->lines[0]->vat_cents)->toBe(2200)
        ->and($day->lines[1]->gross_cents)->toBe(5500);
});

it('creates an RF19 day from sale lines without VAT rates', function () {
    $day = app(DailyReceiptWriter::class)->save(null, [
        'date' => '2026-12-02',
        'status' => 'confirmed',
        'regime' => 'RF19',
        'notes' => null,
        'lines' => [
            ['description' => 'Servizio A', 'gross_cents' => 10000],
            ['description' => 'Servizio B', 'gross_cents' => 15000],
        ],
    ]);

    expect($day->regime_at_save)->toBe(FiscalRegime::RF19)
        ->and($day->total_cents)->toBe(25000)
        ->and($day->lines)->toHaveCount(2)
        ->and($day->lines[0]->vat_rate)->toBeNull()
        ->and($day->lines[0]->vat_cents)->toBe(0);
});

it('rejects a second closure on the same date', function () {
    app(DailyReceiptWriter::class)->save(null, [
        'date' => '2026-12-03',
        'status' => 'draft',
        'regime' => 'RF19',
        'lines' => [
            ['gross_cents' => 1000],
        ],
    ]);

    expect(fn () => app(DailyReceiptWriter::class)->save(null, [
        'date' => '2026-12-03',
        'status' => 'confirmed',
        'regime' => 'RF19',
        'lines' => [
            ['gross_cents' => 2000],
        ],
    ]))->toThrow(InvalidArgumentException::class);
});

it('saves multiple RF01 sales from the Livewire form', function () {
    $settings = app(CompanySettings::class);
    $settings->company_fiscal_regime = 'RF01';
    $settings->save();

    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::receipts.form')
        ->set('date', '2026-12-10')
        ->set('status', 'confirmed')
        ->set('lines.0.description', 'Vendita 1')
        ->set('lines.0.vat_rate', VatRate::R22->value)
        ->set('lines.0.gross_euros', '122,00')
        ->call('addLine')
        ->set('lines.1.description', 'Vendita 2')
        ->set('lines.1.vat_rate', VatRate::R22->value)
        ->set('lines.1.gross_euros', '61,00')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('receipts.index'));

    $day = DailyReceipt::query()->whereDate('date', '2026-12-10')->first();

    expect($day)->not->toBeNull()
        ->and($day->total_cents)->toBe(18300)
        ->and($day->lines)->toHaveCount(2)
        ->and($day->regime_at_save)->toBe(FiscalRegime::RF01);
});

it('saves RF19 sales from the Livewire form without VAT columns', function () {
    $settings = app(CompanySettings::class);
    $settings->company_fiscal_regime = 'RF19';
    $settings->save();

    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::receipts.form')
        ->assertSet('regime', 'RF19')
        ->set('date', '2026-12-11')
        ->set('status', 'confirmed')
        ->set('lines.0.gross_euros', '100,00')
        ->call('addLine')
        ->set('lines.1.gross_euros', '50,50')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('receipts.index'));

    $day = DailyReceipt::query()->whereDate('date', '2026-12-11')->first();

    expect($day)->not->toBeNull()
        ->and($day->total_cents)->toBe(15050)
        ->and($day->lines)->toHaveCount(2)
        ->and($day->regime_at_save)->toBe(FiscalRegime::RF19);
});

it('aggregates RF01 sales by VAT rate in the accountant CSV', function () {
    $day = app(DailyReceiptWriter::class)->save(null, [
        'date' => '2026-12-06',
        'status' => 'confirmed',
        'regime' => 'RF01',
        'lines' => [
            ['vat_rate' => VatRate::R22->value, 'gross_cents' => 12200],
            ['vat_rate' => VatRate::R22->value, 'gross_cents' => 12200],
            ['vat_rate' => VatRate::R10->value, 'gross_cents' => 5500],
        ],
    ]);

    expect($day->total_cents)->toBe(29900);

    DailyReceipt::factory()->rf19(25000)->create([
        'date' => '2026-12-07',
        'status' => DailyReceiptStatus::Confirmed,
    ]);

    DailyReceipt::factory()->draft()->rf19(999)->create([
        'date' => '2026-12-08',
    ]);

    $exporter = app(DailyReceiptCsvExporter::class);
    $split22 = VatSplit::fromGross(24400, VatRate::R22);
    $split10 = VatSplit::fromGross(5500, VatRate::R10);

    $rf01Export = $exporter->export('2026-12-01', '2026-12-31', FiscalRegime::RF01, includeDrafts: false);
    expect($rf01Export['filename'])->toBe('daily-receipts-2026-12-01_2026-12-31.csv')
        ->and($rf01Export['content'])->toStartWith("\xEF\xBB\xBF")
        ->and($rf01Export['content'])->toContain('data;aliquota_iva;imponibile;iva;totale_riga;note;stato')
        ->and($rf01Export['content'])->toContain(sprintf(
            '2026-12-06;R10;%s;%s;55,00',
            number_format($split10['taxable_cents'] / 100, 2, ',', ''),
            number_format($split10['vat_cents'] / 100, 2, ',', ''),
        ))
        ->and($rf01Export['content'])->toContain(sprintf(
            '2026-12-06;R22;%s;%s;244,00',
            number_format($split22['taxable_cents'] / 100, 2, ',', ''),
            number_format($split22['vat_cents'] / 100, 2, ',', ''),
        ))
        ->and($rf01Export['content'])->toContain('2026-12-07;;;')
        ->and($rf01Export['content'])->not->toContain('2026-12-08');

    $rf19Export = $exporter->export('2026-12-01', '2026-12-31', FiscalRegime::RF19, includeDrafts: true);
    expect($rf19Export['content'])->toContain('data;totale;note;stato')
        ->and($rf19Export['content'])->toContain('2026-12-07;250,00')
        ->and($rf19Export['content'])->toContain('2026-12-08;9,99')
        ->and($rf19Export['content'])->not->toContain('aliquota_iva');
});

it('downloads the CSV export for authenticated users', function () {
    $user = User::factory()->create();

    DailyReceipt::factory()->rf19(10000)->create([
        'date' => now()->toDateString(),
        'status' => DailyReceiptStatus::Confirmed,
    ]);

    $settings = app(CompanySettings::class);
    $settings->company_fiscal_regime = 'RF19';
    $settings->save();

    $this->actingAs($user)
        ->get(route('receipts.export', [
            'from' => now()->startOfMonth()->toDateString(),
            'to' => now()->toDateString(),
        ]))
        ->assertOk()
        ->assertHeader('content-disposition');
});
