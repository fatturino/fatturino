<?php

use App\Contracts\EnvironmentCapabilities;
use App\Models\User;
use App\Services\DemoCapabilities;
use App\Settings\CompanySettings;
use App\Settings\InvoiceSettings;
use App\Support\FiscalYearConfirmation;
use Livewire\Livewire;

beforeEach(function () {
    $company = app(CompanySettings::class);
    $company->fiscal_year_confirmed = now()->year - 1;
    $company->company_name = 'Rossi SRL';
    $company->company_vat_number = '01114601006';
    $company->company_fiscal_regime = 'RF01';
    $company->company_ateco_codes = [];
    $company->save();
});

it('redirects authenticated users to the fiscal year review when confirmation is missing', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('fiscal-year.review'));
});

it('allows the dashboard when the current year is already confirmed', function () {
    $company = app(CompanySettings::class);
    $company->fiscal_year_confirmed = now()->year;
    $company->save();

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk();
});

it('lets the user confirm an unchanged fiscal situation', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::fiscal-year-review')
        ->call('confirmUnchanged')
        ->assertRedirect(route('dashboard'));

    expect(app(CompanySettings::class)->fiscal_year_confirmed)->toBe(now()->year)
        ->and(session('fiscal_year'))->toBe(now()->year)
        ->and(FiscalYearConfirmation::needsConfirmation())->toBeFalse();

    $this->get(route('dashboard'))->assertOk();
});

it('updates company and invoice settings when the situation changed', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::fiscal-year-review')
        ->call('startChanges')
        ->assertSet('step', 'edit')
        ->set('company_name', 'Bianchi Ditta Individuale')
        ->set('company_fiscal_regime', 'RF19')
        ->set('company_vat_number', 'IT01114601006')
        ->set('company_tax_code', 'BNCGPP80A01H501U')
        ->set('company_address', 'Via Verdi 2')
        ->set('company_postal_code', '20121')
        ->set('company_city', 'Milano')
        ->set('company_province', 'MI')
        ->set('company_country', 'IT')
        ->set('company_pec', 'info@bianchi.test')
        ->set('company_sdi_code', 'ABC1234')
        ->call('saveChanges')
        ->assertRedirect(route('dashboard'));

    $company = app(CompanySettings::class);
    $invoice = app(InvoiceSettings::class);

    expect($company->company_name)->toBe('Bianchi Ditta Individuale')
        ->and($company->company_fiscal_regime)->toBe('RF19')
        ->and($company->fiscal_year_confirmed)->toBe(now()->year)
        ->and($invoice->withholding_tax_enabled)->toBeFalse()
        ->and($invoice->auto_stamp_duty)->toBeTrue()
        ->and(session('fiscal_year'))->toBe(now()->year);
});

it('hides the edit path when company settings cannot be changed', function () {
    app()->instance(EnvironmentCapabilities::class, new DemoCapabilities);

    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::fiscal-year-review')
        ->assertSet('canEditCompany', false)
        ->assertSee(__('app.fiscal_year_review.readonly_hint'))
        ->assertDontSee(__('app.fiscal_year_review.changed'))
        ->call('startChanges')
        ->assertForbidden();
});

it('still allows logout while confirmation is pending', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

it('redirects away from the review page once the year is confirmed', function () {
    $company = app(CompanySettings::class);
    $company->fiscal_year_confirmed = now()->year;
    $company->save();

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('fiscal-year.review'))
        ->assertRedirect(route('dashboard'));
});
