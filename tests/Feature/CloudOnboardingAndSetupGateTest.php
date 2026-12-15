<?php

use App\Models\Tenant;
use App\Models\User;
use App\Providers\CloudTenancyServiceProvider;
use App\Settings\CompanySettings;
use App\Settings\InvoiceSettings;
use Database\Seeders\CloudOnboardingSeeder;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Stancl\Tenancy\TenancyServiceProvider;

it('returns 404 for setup when cloud mode is enabled', function () {
    config()->set('cloud.enabled', true);

    $this->get(route('setup'))->assertNotFound();

    Livewire::test('pages::setup')->assertStatus(404);
});

it('blocks requests when cloud entitlement is expired', function () {
    config()->set('cloud.enabled', true);
    config()->set('cloud.billing.status', 'expired');
    config()->set('cloud.billing.access_until', now()->subDay()->toIso8601String());
    config()->set('cloud.billing_url', 'https://cloud.example.test/billing');

    User::factory()->create();

    $this->get(route('login'))
        ->assertStatus(402)
        ->assertSee('Riprendi Fatturino Cloud', false)
        ->assertSee('Gestisci abbonamento', false)
        ->assertSee('https://cloud.example.test/billing', false)
        ->assertSee('https://cloud.example.test/login', false);
});

it('allows requests when cloud entitlement is comped', function () {
    config()->set('cloud.enabled', true);
    config()->set('cloud.billing.status', 'comped');
    config()->set('cloud.billing.access_until', null);

    User::factory()->create();

    $this->get(route('login'))->assertOk();
});

it('seeds the admin user and company settings from tenant onboarding data', function () {
    config()->set('cloud.enabled', true);
    config()->set('database.connections.central', config('database.connections.sqlite'));
    config()->set('database.connections.central.database', ':memory:');
    config()->set('tenancy.central_domains', ['cloud.fatturino.test']);
    config()->set('tenancy.database.central_connection', 'central');
    config()->set('tenancy.database.template_tenant_connection', 'sqlite');

    $provider = new CloudTenancyServiceProvider(app());
    $provider->register();
    $provider->boot();

    if (app()->getProviders(TenancyServiceProvider::class) === []) {
        app()->register(TenancyServiceProvider::class);
    }

    $tenant = new Tenant([
        'id' => 'onboard-tenant',
        'tenancy_db_name' => ':memory:',
        'app_key' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
        'app_url' => 'https://onboard.fatturino.test',
        'app_instance_id' => 'onboard',
        'onboarding' => [
            'name' => 'Mario Rossi',
            'email' => 'mario@example.test',
            'company_name' => 'Rossi SRL',
            'company_vat_number' => '01114601006',
            'company_tax_code' => 'RSSMRA80A01H501U',
            'company_fiscal_regime' => 'RF19',
            'company_address' => 'Via Roma 1',
            'company_city' => 'Milano',
            'company_postal_code' => '20100',
            'company_province' => 'MI',
            'company_country' => 'IT',
            'company_pec' => 'amministrazione@rossi.test',
            'company_sdi_code' => 'ABC1234',
            'withholding_tax_enabled' => false,
            'auto_stamp_duty' => true,
            'company_ateco_codes' => ['62.10.00', '62.20.10'],
        ],
        'tenant_admin_password' => 'password-setup',
    ]);

    tenancy()->initialize($tenant);

    try {
        Artisan::call('migrate', [
            '--force' => true,
            '--database' => 'tenant',
            '--path' => [database_path('migrations'), database_path('settings')],
            '--realpath' => true,
        ]);

        // Tenant :memory: can share connection state with prior examples; start from an empty users table.
        User::query()->delete();
        app()->forgetInstance(CompanySettings::class);
        app()->forgetInstance(InvoiceSettings::class);

        (new CloudOnboardingSeeder)->run();

        expect(User::query()->where('email', 'mario@example.test')->exists())->toBeTrue()
            ->and((bool) User::query()->where('email', 'mario@example.test')->value('is_admin'))->toBeTrue()
            ->and(app(CompanySettings::class)->company_name)->toBe('Rossi SRL')
            ->and(app(CompanySettings::class)->company_fiscal_regime)->toBe('RF19')
            ->and(app(CompanySettings::class)->company_ateco_codes)->toBe(['62.10.00', '62.20.10'])
            ->and(app(InvoiceSettings::class)->auto_stamp_duty)->toBeTrue();
    } finally {
        tenancy()->end();
        config()->set('database.default', 'sqlite');
        app('db')->setDefaultConnection('sqlite');
    }
});
