<?php

use App\Contracts\EnvironmentCapabilities;
use App\Enums\AtecoCode;
use App\Enums\FiscalRegime;
use App\Rules\ItalianVatNumber;
use App\Settings\CompanySettings;
use App\Settings\InvoiceSettings;
use App\Support\FiscalRegimePolicy;
use App\Support\FiscalYearConfirmation;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::guest')] #[Title('Fatturino - Conferma anno fiscale')] class extends Component {
    public string $step = 'choice';

    public int $year;

    public bool $canEditCompany = true;

    public string $company_name = '';

    public string $company_vat_number = '';

    public string $company_tax_code = '';

    public string $company_address = '';

    public string $company_postal_code = '';

    public string $company_city = '';

    public string $company_province = '';

    public string $company_country = 'IT';

    public string $company_pec = '';

    public string $company_sdi_code = '';

    public string $company_fiscal_regime = 'RF01';

    public bool $rf19_self_invoices_enabled = false;

    public array $company_ateco_codes = [];

    public bool $withholding_tax_enabled = false;

    public bool $auto_stamp_duty = false;

    public function mount(CompanySettings $company, InvoiceSettings $invoice): void
    {
        if (! FiscalYearConfirmation::needsConfirmation($company)) {
            $this->redirectRoute('dashboard', navigate: false);

            return;
        }

        $this->year = FiscalYearConfirmation::currentYear();
        $this->canEditCompany = app(EnvironmentCapabilities::class)->can('edit-company-settings');
        $this->fillFromSettings($company, $invoice);
    }

    public function confirmUnchanged(CompanySettings $company): void
    {
        FiscalYearConfirmation::confirmCurrentYear($company);
        $this->redirectRoute('dashboard', navigate: false);
    }

    public function startChanges(): void
    {
        abort_unless($this->canEditCompany, 403);
        $this->step = 'edit';
    }

    public function backToChoice(): void
    {
        $this->step = 'choice';
        $this->resetValidation();
    }

    public function updatedCompanyFiscalRegime(): void
    {
        $this->applyFiscalRegimeDefaults();
    }

    public function saveChanges(CompanySettings $company, InvoiceSettings $invoice): void
    {
        abort_unless($this->canEditCompany, 403);

        $this->company_ateco_codes = collect($this->company_ateco_codes)
            ->filter(fn (mixed $code) => is_string($code) && trim($code) !== '')
            ->map(fn (string $code) => trim($code))
            ->unique()
            ->values()
            ->all();

        $validated = $this->validate($this->editRules());
        $validated['company_vat_number'] = ItalianVatNumber::normalize($validated['company_vat_number'] ?: null) ?? '';
        $validated['company_ateco_codes'] = $this->company_ateco_codes;

        $oldRegime = $company->company_fiscal_regime;
        $oldRf19 = $company->rf19_self_invoices_enabled;

        foreach ([
            'company_name',
            'company_vat_number',
            'company_tax_code',
            'company_address',
            'company_postal_code',
            'company_city',
            'company_province',
            'company_country',
            'company_pec',
            'company_sdi_code',
            'company_fiscal_regime',
            'rf19_self_invoices_enabled',
            'company_ateco_codes',
        ] as $field) {
            $company->{$field} = $validated[$field];
        }

        $invoicePayload = FiscalRegimePolicy::normalizeInvoiceSettingsPayload([
            'withholding_tax_enabled' => (bool) $validated['withholding_tax_enabled'],
            'auto_stamp_duty' => (bool) $validated['auto_stamp_duty'],
            'default_split_payment' => $invoice->default_split_payment,
            'default_vat_payability' => $invoice->default_vat_payability,
        ], $company->company_fiscal_regime);

        $invoice->withholding_tax_enabled = (bool) $invoicePayload['withholding_tax_enabled'];
        $invoice->auto_stamp_duty = (bool) $invoicePayload['auto_stamp_duty'];
        $invoice->default_split_payment = (bool) $invoicePayload['default_split_payment'];
        $invoice->default_vat_payability = (string) $invoicePayload['default_vat_payability'];

        $company->save();
        $invoice->save();

        if ($oldRegime !== $company->company_fiscal_regime || $oldRf19 !== $company->rf19_self_invoices_enabled) {
            Log::info('Fiscal regime settings updated during year review', [
                'user_id' => request()->user()?->id,
                'old_regime' => $oldRegime,
                'new_regime' => $company->company_fiscal_regime,
                'old_rf19_self_invoices_enabled' => $oldRf19,
                'new_rf19_self_invoices_enabled' => $company->rf19_self_invoices_enabled,
            ]);
        }

        FiscalYearConfirmation::confirmCurrentYear($company);
        $this->redirectRoute('dashboard', navigate: false);
    }

    public function fiscalRegimes(): array
    {
        return FiscalRegime::options();
    }

    public function countries(): array
    {
        return [
            ['value' => 'IT', 'label' => 'Italia'],
            ['value' => 'AT', 'label' => 'Austria'],
            ['value' => 'BE', 'label' => 'Belgio'],
            ['value' => 'BG', 'label' => 'Bulgaria'],
            ['value' => 'CY', 'label' => 'Cipro'],
            ['value' => 'HR', 'label' => 'Croazia'],
            ['value' => 'DK', 'label' => 'Danimarca'],
            ['value' => 'EE', 'label' => 'Estonia'],
            ['value' => 'FI', 'label' => 'Finlandia'],
            ['value' => 'FR', 'label' => 'Francia'],
            ['value' => 'DE', 'label' => 'Germania'],
            ['value' => 'GR', 'label' => 'Grecia'],
            ['value' => 'IE', 'label' => 'Irlanda'],
            ['value' => 'LV', 'label' => 'Lettonia'],
            ['value' => 'LT', 'label' => 'Lituania'],
            ['value' => 'LU', 'label' => 'Lussemburgo'],
            ['value' => 'MT', 'label' => 'Malta'],
            ['value' => 'NL', 'label' => 'Paesi Bassi'],
            ['value' => 'PL', 'label' => 'Polonia'],
            ['value' => 'PT', 'label' => 'Portogallo'],
            ['value' => 'CZ', 'label' => 'Repubblica Ceca'],
            ['value' => 'RO', 'label' => 'Romania'],
            ['value' => 'SK', 'label' => 'Slovacchia'],
            ['value' => 'SI', 'label' => 'Slovenia'],
            ['value' => 'ES', 'label' => 'Spagna'],
            ['value' => 'SE', 'label' => 'Svezia'],
            ['value' => 'HU', 'label' => 'Ungheria'],
            ['value' => 'CH', 'label' => 'Svizzera'],
            ['value' => 'GB', 'label' => 'Regno Unito'],
            ['value' => 'US', 'label' => 'Stati Uniti'],
            ['value' => 'CN', 'label' => 'Cina'],
        ];
    }

    public function regimeLabel(): string
    {
        return FiscalRegime::tryFrom($this->company_fiscal_regime)?->label()
            ?? $this->company_fiscal_regime;
    }

    public function atecoSummary(): string
    {
        if ($this->company_ateco_codes === []) {
            return __('app.fiscal_year_review.summary_ateco_empty');
        }

        return collect($this->company_ateco_codes)
            ->map(fn (string $code) => AtecoCode::label($code))
            ->implode(', ');
    }

    private function fillFromSettings(CompanySettings $company, InvoiceSettings $invoice): void
    {
        $this->company_name = $company->company_name;
        $this->company_vat_number = $company->company_vat_number;
        $this->company_tax_code = $company->company_tax_code;
        $this->company_address = $company->company_address;
        $this->company_postal_code = $company->company_postal_code;
        $this->company_city = $company->company_city;
        $this->company_province = $company->company_province;
        $this->company_country = $company->company_country ?: 'IT';
        $this->company_pec = $company->company_pec;
        $this->company_sdi_code = $company->company_sdi_code;
        $this->company_fiscal_regime = $company->company_fiscal_regime ?: 'RF01';
        $this->rf19_self_invoices_enabled = $company->rf19_self_invoices_enabled;
        $this->company_ateco_codes = is_array($company->company_ateco_codes)
            ? array_values($company->company_ateco_codes)
            : [];
        $this->withholding_tax_enabled = $invoice->withholding_tax_enabled;
        $this->auto_stamp_duty = $invoice->auto_stamp_duty;
    }

    private function applyFiscalRegimeDefaults(): void
    {
        if ($this->company_fiscal_regime === FiscalRegime::RF19->value) {
            $this->auto_stamp_duty = true;
            $this->withholding_tax_enabled = false;
        } else {
            $this->auto_stamp_duty = false;
            $this->withholding_tax_enabled = true;
            $this->rf19_self_invoices_enabled = false;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function editRules(): array
    {
        return [
            'company_name' => ['required', 'string', 'min:2'],
            'company_vat_number' => ['nullable', new ItalianVatNumber],
            'company_tax_code' => ['nullable', 'string'],
            'company_address' => ['nullable', 'string'],
            'company_postal_code' => ['nullable', 'string'],
            'company_city' => ['nullable', 'string'],
            'company_province' => ['nullable', 'string', 'max:2'],
            'company_country' => ['required', 'size:2'],
            'company_pec' => ['nullable', 'string'],
            'company_sdi_code' => ['nullable', 'string', 'max:7'],
            'company_fiscal_regime' => ['required', Rule::in(array_column(FiscalRegime::options(), 'value'))],
            'rf19_self_invoices_enabled' => ['boolean'],
            'company_ateco_codes' => ['nullable', 'array'],
            'company_ateco_codes.*' => [Rule::in(array_column(AtecoCode::options(), 'id'))],
            'withholding_tax_enabled' => ['boolean'],
            'auto_stamp_duty' => ['boolean'],
        ];
    }
};
?>

@php
    $inputBase = 'block h-12 w-full rounded-lg border bg-white px-4 text-sm text-content transition-[border-color,box-shadow] duration-150 placeholder:text-content-muted/70 hover:border-border-strong focus:border-primary focus:outline-none focus:ring-3 focus:ring-primary/15';
@endphp

<main class="flex min-h-dvh items-center bg-app-background px-4 py-6 sm:px-6 sm:py-10 lg:px-8">
    <div class="mx-auto w-full max-w-3xl overflow-hidden rounded-xl border border-border bg-surface shadow-[var(--shadow-elevated)]">
        <section class="px-6 py-8 sm:px-10 sm:py-10">
            <img src="{{ asset('brand/logo-dark.svg') }}" alt="Fatturino" class="h-8 w-auto sm:h-9">

            @if ($step === 'choice')
                <header class="mt-8 max-w-xl">
                    <p class="text-sm font-semibold text-primary">{{ __('app.fiscal_year_review.eyebrow', ['year' => $year]) }}</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight text-content sm:text-[2rem]">
                        {{ __('app.fiscal_year_review.title', ['year' => $year]) }}
                    </h1>
                    <p class="mt-3 text-sm leading-6 text-content-muted">
                        {{ __('app.fiscal_year_review.subtitle') }}
                    </p>
                </header>

                <dl class="mt-8 space-y-4 rounded-xl border border-border bg-surface-muted/40 p-5 text-sm">
                    <div>
                        <dt class="font-semibold text-content-muted">{{ __('app.fiscal_year_review.summary_regime') }}</dt>
                        <dd class="mt-1 text-content">{{ $this->regimeLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-content-muted">{{ __('app.fiscal_year_review.summary_company') }}</dt>
                        <dd class="mt-1 text-content">{{ $company_name !== '' ? $company_name : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-content-muted">{{ __('app.fiscal_year_review.summary_vat') }}</dt>
                        <dd class="mt-1 text-content">{{ $company_vat_number !== '' ? $company_vat_number : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-content-muted">{{ __('app.fiscal_year_review.summary_ateco') }}</dt>
                        <dd class="mt-1 text-content">{{ $this->atecoSummary() }}</dd>
                    </div>
                </dl>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <x-button
                        type="button"
                        wire:click="confirmUnchanged"
                        :label="__('app.fiscal_year_review.unchanged')"
                        size="cta"
                        spinner="confirmUnchanged"
                    />
                    @if ($canEditCompany)
                        <x-button
                            type="button"
                            wire:click="startChanges"
                            :label="__('app.fiscal_year_review.changed')"
                            variant="secondary"
                            size="cta"
                        />
                    @else
                        <p class="text-sm text-content-muted">{{ __('app.fiscal_year_review.readonly_hint') }}</p>
                    @endif
                </div>
            @else
                <header class="mt-8 max-w-xl">
                    <p class="text-sm font-semibold text-primary">{{ __('app.fiscal_year_review.edit_eyebrow', ['year' => $year]) }}</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight text-content sm:text-[2rem]">
                        {{ __('app.fiscal_year_review.edit_title') }}
                    </h1>
                    <p class="mt-3 text-sm leading-6 text-content-muted">
                        {{ __('app.fiscal_year_review.edit_subtitle') }}
                    </p>
                </header>

                @if ($errors->any())
                    <div class="mt-6 rounded-lg border border-danger/20 bg-danger-bg px-4 py-3 text-sm leading-5 text-danger" role="alert">
                        <p class="font-semibold">{{ __('app.fiscal_year_review.validation_title') }}</p>
                        <p class="mt-1">{{ __('app.fiscal_year_review.validation_body') }}</p>
                    </div>
                @endif

                <form wire:submit="saveChanges" class="mt-8 space-y-6" novalidate>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2 space-y-2">
                            <label for="company_fiscal_regime" class="block text-sm font-semibold text-content">{{ __('app.fiscal_year_review.field_regime') }} *</label>
                            <x-select wire:model.live="company_fiscal_regime" :options="$this->fiscalRegimes()" option-value="value" option-label="label" />
                        </div>
                        @if ($company_fiscal_regime === 'RF19')
                            <div class="sm:col-span-2">
                                <x-toggle wire:model="rf19_self_invoices_enabled" :label="__('app.fiscal_year_review.field_rf19_self')" :hint="__('app.fiscal_year_review.field_rf19_self_hint')" />
                            </div>
                        @endif
                        <div class="sm:col-span-2 space-y-2">
                            <label for="company_name" class="block text-sm font-semibold text-content">{{ __('app.fiscal_year_review.field_name') }} *</label>
                            <input wire:model="company_name" id="company_name" type="text" autocomplete="organization" @class([$inputBase, 'border-border' => ! $errors->has('company_name'), 'border-danger' => $errors->has('company_name')])>
                            @error('company_name') <p class="text-sm text-danger" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-2">
                            <label for="company_vat_number" class="block text-sm font-semibold text-content">{{ __('app.fiscal_year_review.field_vat') }}</label>
                            <input wire:model="company_vat_number" id="company_vat_number" type="text" @class([$inputBase, 'border-border' => ! $errors->has('company_vat_number'), 'border-danger' => $errors->has('company_vat_number')])>
                            @error('company_vat_number') <p class="text-sm text-danger" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-2">
                            <label for="company_tax_code" class="block text-sm font-semibold text-content">{{ __('app.fiscal_year_review.field_tax_code') }}</label>
                            <input wire:model="company_tax_code" id="company_tax_code" type="text" @class([$inputBase, 'border-border' => ! $errors->has('company_tax_code'), 'border-danger' => $errors->has('company_tax_code')])>
                            @error('company_tax_code') <p class="text-sm text-danger" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2 space-y-2">
                            <label for="company_address" class="block text-sm font-semibold text-content">{{ __('app.fiscal_year_review.field_address') }}</label>
                            <input wire:model="company_address" id="company_address" type="text" autocomplete="street-address" @class([$inputBase, 'border-border' => ! $errors->has('company_address'), 'border-danger' => $errors->has('company_address')])>
                        </div>
                        <div class="space-y-2">
                            <label for="company_postal_code" class="block text-sm font-semibold text-content">{{ __('app.fiscal_year_review.field_postal') }}</label>
                            <input wire:model="company_postal_code" id="company_postal_code" type="text" autocomplete="postal-code" @class([$inputBase, 'border-border'])>
                        </div>
                        <div class="space-y-2">
                            <label for="company_city" class="block text-sm font-semibold text-content">{{ __('app.fiscal_year_review.field_city') }}</label>
                            <input wire:model="company_city" id="company_city" type="text" autocomplete="address-level2" @class([$inputBase, 'border-border'])>
                        </div>
                        <div class="space-y-2">
                            <label for="company_province" class="block text-sm font-semibold text-content">{{ __('app.fiscal_year_review.field_province') }}</label>
                            <input wire:model="company_province" id="company_province" type="text" maxlength="2" @class([$inputBase, 'border-border'])>
                        </div>
                        <div class="space-y-2">
                            <label for="company_country" class="block text-sm font-semibold text-content">{{ __('app.fiscal_year_review.field_country') }} *</label>
                            <x-select wire:model="company_country" :options="$this->countries()" option-value="value" option-label="label" />
                        </div>
                        <div class="space-y-2">
                            <label for="company_pec" class="block text-sm font-semibold text-content">{{ __('app.fiscal_year_review.field_pec') }}</label>
                            <input wire:model="company_pec" id="company_pec" type="text" @class([$inputBase, 'border-border'])>
                        </div>
                        <div class="space-y-2">
                            <label for="company_sdi_code" class="block text-sm font-semibold text-content">{{ __('app.fiscal_year_review.field_sdi') }}</label>
                            <input wire:model="company_sdi_code" id="company_sdi_code" type="text" maxlength="7" @class([$inputBase, 'border-border'])>
                        </div>
                        <div class="sm:col-span-2">
                            <x-settings.ateco-codes :codes="$company_ateco_codes" />
                        </div>
                        <div class="sm:col-span-2 space-y-3 rounded-xl border border-border p-4">
                            <p class="text-sm font-semibold text-content">{{ __('app.fiscal_year_review.invoice_defaults') }}</p>
                            <x-toggle wire:model="withholding_tax_enabled" :label="__('app.fiscal_year_review.field_withholding')" :hint="__('app.fiscal_year_review.field_withholding_hint')" />
                            <x-toggle wire:model="auto_stamp_duty" :label="__('app.fiscal_year_review.field_stamp')" :hint="__('app.fiscal_year_review.field_stamp_hint')" />
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-border-light pt-5 sm:flex-row sm:items-center">
                        <x-button
                            type="submit"
                            :label="__('app.fiscal_year_review.save_and_confirm')"
                            size="cta"
                            spinner="saveChanges"
                        />
                        <button
                            type="button"
                            wire:click="backToChoice"
                            class="inline-flex h-12 items-center justify-center rounded-lg px-4 text-sm font-semibold text-content-muted transition hover:bg-surface-muted hover:text-content"
                        >
                            {{ __('app.fiscal_year_review.back') }}
                        </button>
                    </div>
                </form>
            @endif

            <form method="POST" action="{{ route('logout') }}" class="mt-8 border-t border-border-light pt-5">
                @csrf
                <button type="submit" class="text-sm font-medium text-content-muted transition hover:text-content">
                    {{ __('app.fiscal_year_review.logout') }}
                </button>
            </form>
        </section>
    </div>
</main>
