<?php

namespace Database\Seeders;

use App\Models\User;
use App\Settings\CompanySettings;
use App\Settings\InvoiceSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class CloudOnboardingSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('cloud.enabled')) {
            return;
        }

        if (! function_exists('tenant') || tenant() === null) {
            Log::warning('CloudOnboardingSeeder skipped: tenancy is not initialized.');

            return;
        }

        /** @var array<string, mixed>|null $onboarding */
        $onboarding = tenant('onboarding');
        $password = tenant('tenant_admin_password');

        if (! is_array($onboarding) || $onboarding === []) {
            Log::warning('CloudOnboardingSeeder skipped: onboarding payload missing.', [
                'tenant_id' => tenant('id'),
            ]);

            return;
        }

        if (User::query()->exists()) {
            return;
        }

        if (! is_string($password) || $password === '') {
            throw new \RuntimeException('Cloud onboarding requires tenant_admin_password on the tenant record.');
        }

        User::query()->create([
            'name' => (string) ($onboarding['name'] ?? 'Admin'),
            'email' => (string) $onboarding['email'],
            'password' => Hash::make($password),
            'is_admin' => true,
        ]);

        $company = app(CompanySettings::class);
        $company->company_name = (string) ($onboarding['company_name'] ?? '');
        $company->company_vat_number = (string) ($onboarding['company_vat_number'] ?? '');
        $company->company_tax_code = (string) ($onboarding['company_tax_code'] ?? '');
        $company->company_fiscal_regime = (string) ($onboarding['company_fiscal_regime'] ?? 'RF01');
        $company->company_address = (string) ($onboarding['company_address'] ?? '');
        $company->company_city = (string) ($onboarding['company_city'] ?? '');
        $company->company_postal_code = (string) ($onboarding['company_postal_code'] ?? '');
        $company->company_province = (string) ($onboarding['company_province'] ?? '');
        $company->company_country = (string) ($onboarding['company_country'] ?? 'IT');
        $company->company_pec = (string) ($onboarding['company_pec'] ?? '');
        $company->company_sdi_code = (string) ($onboarding['company_sdi_code'] ?? '0000000');
        $company->company_ateco_codes = $this->atecoCodes($onboarding);
        $company->rf19_self_invoices_enabled = false;
        $company->save();
        app()->forgetInstance(CompanySettings::class);

        $invoice = app(InvoiceSettings::class);
        $invoice->withholding_tax_enabled = (bool) ($onboarding['withholding_tax_enabled'] ?? false);
        $invoice->auto_stamp_duty = (bool) ($onboarding['auto_stamp_duty'] ?? false);
        $invoice->save();
    }

    /**
     * @param  array<string, mixed>  $onboarding
     * @return list<string>|null
     */
    private function atecoCodes(array $onboarding): ?array
    {
        $raw = $onboarding['company_ateco_codes'] ?? null;

        if (! is_array($raw) || $raw === []) {
            return null;
        }

        $codes = array_values(array_unique(array_filter(
            array_map(
                static fn (mixed $code): string => is_string($code) ? trim($code) : '',
                $raw,
            ),
            static fn (string $code): bool => $code !== '',
        )));

        return $codes === [] ? null : $codes;
    }
}
