<?php

use App\Enums\FiscalRegime;
use App\Models\User;
use App\Rules\ItalianVatNumber;
use App\Settings\CompanySettings;
use App\Settings\InvoiceSettings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::guest')] class extends Component {
    public function title(): string
    {
        return __('app.setup.page_title');
    }

    public int $step = 1;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $company_name = '';

    public string $company_vat_number = '';

    public string $company_tax_code = '';

    public string $company_fiscal_regime = 'RF01';

    public bool $withholding_tax_enabled = false;

    public bool $auto_stamp_duty = false;

    public string $company_address = '';

    public string $company_city = '';

    public string $company_postal_code = '';

    public string $company_province = '';

    public string $company_country = 'IT';

    public string $company_pec = '';

    public string $company_sdi_code = '0000000';

    public function mount(CompanySettings $settings): void
    {
        if (config('cloud.enabled')) {
            abort(404);
        }
        if (User::query()->exists()) {
            $this->redirectRoute('login', navigate: false);

            return;
        }
        $this->step = min(3, max(1, (int) session('setup_step', 1)));
        $sessionData = session('setup_data', []);
        $boolFields = ['withholding_tax_enabled', 'auto_stamp_duty'];
        foreach (array_merge([
            'company_name' => $settings->company_name,
            'company_vat_number' => $settings->company_vat_number,
            'company_tax_code' => $settings->company_tax_code,
            'company_fiscal_regime' => $settings->company_fiscal_regime ?: 'RF01',
            'company_address' => $settings->company_address,
            'company_city' => $settings->company_city,
            'company_postal_code' => $settings->company_postal_code,
            'company_province' => $settings->company_province,
            'company_country' => $settings->company_country ?: 'IT',
            'company_pec' => $settings->company_pec,
            'company_sdi_code' => $settings->company_sdi_code ?: '0000000',
        ], $sessionData) as $field => $value) {
            if (! property_exists($this, $field)) {
                continue;
            }
            $this->{$field} = in_array($field, $boolFields, true)
                ? filter_var($value, FILTER_VALIDATE_BOOLEAN)
                : (string) $value;
        }
        $hasInvoicePreferences = array_key_exists('withholding_tax_enabled', $sessionData)
            || array_key_exists('auto_stamp_duty', $sessionData);
        if (! $hasInvoicePreferences) {
            $this->applyFiscalRegimeDefaults();
        }
    }

    public function updatedName(): void
    {
        if ($this->company_name === '') {
            $this->company_name = $this->name;
        }
    }

    public function updatedCompanyFiscalRegime(): void
    {
        $this->applyFiscalRegimeDefaults();
    }

    public function previous(): void
    {
        if ($this->step > 1) {
            $this->step--;
            $this->resetValidation();
        }
    }

    public function next(CompanySettings $companySettings, InvoiceSettings $invoiceSettings): void
    {
        if (config('cloud.enabled')) {
            abort(404);
        }
        $rules = match ($this->step) {
            1 => ['name' => ['required', 'min:2'], 'email' => ['required', 'email', 'unique:users,email'], 'password' => ['required', 'min:8', 'confirmed'], 'password_confirmation' => ['required']],
            2 => ['company_name' => ['required', 'min:2'], 'company_vat_number' => ['required', new ItalianVatNumber], 'company_tax_code' => ['required'], 'company_fiscal_regime' => ['required', 'in:RF01,RF19']],
            3 => ['company_address' => ['required'], 'company_postal_code' => ['required'], 'company_city' => ['required'], 'company_province' => ['required', 'size:2'], 'company_country' => ['required', 'size:2'], 'company_pec' => ['required', 'email'], 'company_sdi_code' => ['required', 'size:7']],
        };
        $this->validate($rules);
        $this->persistStep();
        if ($this->step < 3) {
            session(['setup_step' => ++$this->step]);

            return;
        }
        $user = User::create(['name' => $this->name, 'email' => $this->email, 'password' => Hash::make($this->password), 'is_admin' => true]);
        $companySettings->company_name = $this->company_name;
        $companySettings->company_vat_number = ItalianVatNumber::normalize($this->company_vat_number) ?? '';
        foreach (['company_tax_code', 'company_fiscal_regime', 'company_address', 'company_city', 'company_postal_code', 'company_province', 'company_country', 'company_pec', 'company_sdi_code'] as $field) {
            $companySettings->{$field} = $this->{$field};
        }
        $companySettings->rf19_self_invoices_enabled = false;
        $companySettings->save();
        $invoiceSettings->withholding_tax_enabled = $this->withholding_tax_enabled;
        $invoiceSettings->auto_stamp_duty = $this->auto_stamp_duty;
        $invoiceSettings->save();
        Auth::login($user);
        session()->regenerate();
        session()->forget(['setup_step', 'setup_data']);
        $this->redirectRoute('dashboard', navigate: false);
    }

    private function persistStep(): void
    {
        $data = session('setup_data', []);
        foreach (match ($this->step) {
            1 => ['name', 'email'],
            2 => ['company_name', 'company_vat_number', 'company_tax_code', 'company_fiscal_regime'],
            3 => ['company_address', 'company_city', 'company_postal_code', 'company_province', 'company_country', 'company_pec', 'company_sdi_code', 'withholding_tax_enabled', 'auto_stamp_duty'],
        } as $field) {
            $data[$field] = $field === 'company_vat_number' ? ItalianVatNumber::normalize($this->{$field}) : $this->{$field};
        }
        session(['setup_data' => $data]);
    }

    private function applyFiscalRegimeDefaults(): void
    {
        if ($this->company_fiscal_regime === FiscalRegime::RF19->value) {
            $this->auto_stamp_duty = true;
            $this->withholding_tax_enabled = false;
        } else {
            $this->auto_stamp_duty = false;
            $this->withholding_tax_enabled = true;
        }
    }
};
?>

@php
    $inputBase = 'block h-12 w-full rounded-lg border bg-white px-4 text-sm text-content transition-[border-color,box-shadow] duration-150 placeholder:text-content-muted/70 hover:border-border-strong focus:border-primary focus:outline-none focus:ring-3 focus:ring-primary/15';
    $stepTitles = __('app.setup.steps');
@endphp

<main class="flex min-h-dvh items-center bg-app-background px-4 py-6 sm:px-6 sm:py-10 lg:px-8">
    <div class="mx-auto grid w-full max-w-6xl overflow-hidden rounded-xl border border-border bg-surface shadow-[var(--shadow-elevated)] lg:grid-cols-[minmax(0,0.94fr)_minmax(23rem,1.06fr)]">
        <section class="px-6 py-8 sm:px-10 sm:py-10 lg:px-14 lg:py-14">
            <img src="{{ asset('brand/logo-dark.svg') }}" alt="Fatturino" class="h-8 w-auto sm:h-9">

            <div class="mt-8 flex gap-2 sm:mt-10" role="list" aria-label="{{ __('app.setup.progress_aria') }}">
                @foreach (__('app.setup.step_labels') as $index => $label)
                    <div
                        role="listitem"
                        @class([
                            'flex-1 border-t-2 pt-2 text-xs font-semibold tracking-wide',
                            'border-primary text-primary' => $step >= $index + 1,
                            'border-border text-content-muted' => $step < $index + 1,
                        ])
                    >
                        {{ $index + 1 }}. {{ $label }}
                    </div>
                @endforeach
            </div>

            <header class="mt-8 max-w-md">
                <p class="text-sm font-semibold text-primary">{{ $stepTitles[$step]['eyebrow'] }}</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-content sm:text-[2rem]">{{ $stepTitles[$step]['title'] }}</h1>
                <p class="mt-3 max-w-sm text-sm leading-6 text-content-muted">{{ $stepTitles[$step]['subtitle'] }}</p>
            </header>

            @if ($errors->any())
                <div class="mt-6 rounded-lg border border-danger/20 bg-danger-bg px-4 py-3 text-sm leading-5 text-danger" role="alert" tabindex="-1" aria-labelledby="setup-error-title">
                    <p id="setup-error-title" class="font-semibold">{{ __('app.setup.errors_title') }}</p>
                    <p class="mt-1">{{ __('app.setup.errors_lead') }}</p>
                </div>
            @endif

            <form wire:submit="next" class="mt-8 space-y-5" novalidate aria-busy="false" wire:loading.attr="aria-busy" wire:target="next">
                <p class="text-sm text-content-muted">{{ __('app.setup.required_fields_hint') }}</p>

                @if ($step === 1)
                    <div class="space-y-2">
                        <label for="name" class="block text-sm font-semibold text-content">{{ __('app.setup.account_name') }} *</label>
                        <input
                            wire:model="name"
                            id="name"
                            type="text"
                            autocomplete="name"
                            autofocus
                            @class([$inputBase, 'border-border' => ! $errors->has('name'), 'border-danger focus:border-danger focus:ring-danger/15' => $errors->has('name')])
                            @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                        >
                        @error('name')
                            <p id="name-error" class="text-sm leading-5 text-danger" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-2">
                        <label for="email" class="block text-sm font-semibold text-content">{{ __('app.setup.account_email') }} *</label>
                        <input
                            wire:model="email"
                            id="email"
                            type="email"
                            inputmode="email"
                            autocomplete="email"
                            @class([$inputBase, 'border-border' => ! $errors->has('email'), 'border-danger focus:border-danger focus:ring-danger/15' => $errors->has('email')])
                            @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                        >
                        @error('email')
                            <p id="email-error" class="text-sm leading-5 text-danger" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-2">
                        <label for="password" class="block text-sm font-semibold text-content">{{ __('app.setup.account_password') }} *</label>
                        <input
                            wire:model="password"
                            id="password"
                            type="password"
                            autocomplete="new-password"
                            @class([$inputBase, 'border-border' => ! $errors->has('password'), 'border-danger focus:border-danger focus:ring-danger/15' => $errors->has('password')])
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                        >
                        @error('password')
                            <p id="password-error" class="text-sm leading-5 text-danger" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-2">
                        <label for="password_confirmation" class="block text-sm font-semibold text-content">{{ __('app.setup.account_password_confirm') }} *</label>
                        <input
                            wire:model="password_confirmation"
                            id="password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            @class([$inputBase, 'border-border' => ! $errors->has('password_confirmation'), 'border-danger focus:border-danger focus:ring-danger/15' => $errors->has('password_confirmation')])
                            @error('password_confirmation') aria-invalid="true" aria-describedby="password_confirmation-error" @enderror
                        >
                        @error('password_confirmation')
                            <p id="password_confirmation-error" class="text-sm leading-5 text-danger" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                @elseif ($step === 2)
                    <div class="space-y-2">
                        <label for="company_name" class="block text-sm font-semibold text-content">{{ __('app.setup.company_name_label') }}</label>
                        <input
                            wire:model="company_name"
                            id="company_name"
                            type="text"
                            autocomplete="organization"
                            autofocus
                            @class([$inputBase, 'border-border' => ! $errors->has('company_name'), 'border-danger focus:border-danger focus:ring-danger/15' => $errors->has('company_name')])
                            @error('company_name') aria-invalid="true" aria-describedby="company_name-error" @enderror
                        >
                        @error('company_name')
                            <p id="company_name-error" class="text-sm leading-5 text-danger" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="space-y-2">
                            <label for="company_vat_number" class="block text-sm font-semibold text-content">{{ __('app.settings.company.vat_number') }} *</label>
                            <input
                                wire:model="company_vat_number"
                                id="company_vat_number"
                                type="text"
                                @class([$inputBase, 'border-border' => ! $errors->has('company_vat_number'), 'border-danger focus:border-danger focus:ring-danger/15' => $errors->has('company_vat_number')])
                                @error('company_vat_number') aria-invalid="true" aria-describedby="company_vat_number-error" @enderror
                            >
                            @error('company_vat_number')
                                <p id="company_vat_number-error" class="text-sm leading-5 text-danger" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-2">
                            <label for="company_tax_code" class="block text-sm font-semibold text-content">{{ __('app.settings.company.tax_code') }} *</label>
                            <input
                                wire:model="company_tax_code"
                                id="company_tax_code"
                                type="text"
                                @class([$inputBase, 'border-border' => ! $errors->has('company_tax_code'), 'border-danger focus:border-danger focus:ring-danger/15' => $errors->has('company_tax_code')])
                                @error('company_tax_code') aria-invalid="true" aria-describedby="company_tax_code-error" @enderror
                            >
                            @error('company_tax_code')
                                <p id="company_tax_code-error" class="text-sm leading-5 text-danger" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <x-select
                        :label="__('app.setup.fiscal_regime_label')"
                        wire:model.live="company_fiscal_regime"
                        :options="[
                            ['value' => 'RF01', 'title' => \App\Enums\FiscalRegime::RF01->label()],
                            ['value' => 'RF19', 'title' => \App\Enums\FiscalRegime::RF19->label()],
                        ]"
                    />
                @else
                    <div class="space-y-2">
                        <label for="company_address" class="block text-sm font-semibold text-content">{{ __('app.settings.company.address') }} *</label>
                        <input
                            wire:model="company_address"
                            id="company_address"
                            type="text"
                            autocomplete="street-address"
                            autofocus
                            @class([$inputBase, 'border-border' => ! $errors->has('company_address'), 'border-danger focus:border-danger focus:ring-danger/15' => $errors->has('company_address')])
                            @error('company_address') aria-invalid="true" aria-describedby="company_address-error" @enderror
                        >
                        @error('company_address')
                            <p id="company_address-error" class="text-sm leading-5 text-danger" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-5 sm:grid-cols-3">
                        <div class="space-y-2">
                            <label for="company_postal_code" class="block text-sm font-semibold text-content">{{ __('app.settings.company.postal_code') }} *</label>
                            <input
                                wire:model="company_postal_code"
                                id="company_postal_code"
                                type="text"
                                @class([$inputBase, 'border-border' => ! $errors->has('company_postal_code'), 'border-danger focus:border-danger focus:ring-danger/15' => $errors->has('company_postal_code')])
                                @error('company_postal_code') aria-invalid="true" aria-describedby="company_postal_code-error" @enderror
                            >
                            @error('company_postal_code')
                                <p id="company_postal_code-error" class="text-sm leading-5 text-danger" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-2">
                            <label for="company_city" class="block text-sm font-semibold text-content">{{ __('app.settings.company.city') }} *</label>
                            <input
                                wire:model="company_city"
                                id="company_city"
                                type="text"
                                @class([$inputBase, 'border-border' => ! $errors->has('company_city'), 'border-danger focus:border-danger focus:ring-danger/15' => $errors->has('company_city')])
                                @error('company_city') aria-invalid="true" aria-describedby="company_city-error" @enderror
                            >
                            @error('company_city')
                                <p id="company_city-error" class="text-sm leading-5 text-danger" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-2">
                            <label for="company_province" class="block text-sm font-semibold text-content">{{ __('app.settings.company.province') }} *</label>
                            <input
                                wire:model="company_province"
                                id="company_province"
                                type="text"
                                maxlength="2"
                                @class([$inputBase, 'border-border' => ! $errors->has('company_province'), 'border-danger focus:border-danger focus:ring-danger/15' => $errors->has('company_province')])
                                @error('company_province') aria-invalid="true" aria-describedby="company_province-error" @enderror
                            >
                            @error('company_province')
                                <p id="company_province-error" class="text-sm leading-5 text-danger" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label for="company_country" class="block text-sm font-semibold text-content">{{ __('app.settings.company.country') }} *</label>
                        <input
                            wire:model="company_country"
                            id="company_country"
                            type="text"
                            maxlength="2"
                            @class([$inputBase, 'border-border' => ! $errors->has('company_country'), 'border-danger focus:border-danger focus:ring-danger/15' => $errors->has('company_country')])
                            @error('company_country') aria-invalid="true" aria-describedby="company_country-error" @enderror
                        >
                        @error('company_country')
                            <p id="company_country-error" class="text-sm leading-5 text-danger" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-2">
                        <label for="company_pec" class="block text-sm font-semibold text-content">{{ __('app.settings.company.pec') }} *</label>
                        <input
                            wire:model="company_pec"
                            id="company_pec"
                            type="email"
                            @class([$inputBase, 'border-border' => ! $errors->has('company_pec'), 'border-danger focus:border-danger focus:ring-danger/15' => $errors->has('company_pec')])
                            @error('company_pec') aria-invalid="true" aria-describedby="company_pec-error" @enderror
                        >
                        @error('company_pec')
                            <p id="company_pec-error" class="text-sm leading-5 text-danger" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-2">
                        <label for="company_sdi_code" class="block text-sm font-semibold text-content">{{ __('app.settings.company.sdi_code') }} *</label>
                        <input
                            wire:model="company_sdi_code"
                            id="company_sdi_code"
                            type="text"
                            maxlength="7"
                            @class([$inputBase, 'border-border' => ! $errors->has('company_sdi_code'), 'border-danger focus:border-danger focus:ring-danger/15' => $errors->has('company_sdi_code')])
                            @error('company_sdi_code') aria-invalid="true" aria-describedby="company_sdi_code-error" @enderror
                        >
                        @error('company_sdi_code')
                            <p id="company_sdi_code-error" class="text-sm leading-5 text-danger" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-3">
                        <x-toggle wire:model="withholding_tax_enabled" :label="__('app.setup.withholding_toggle')" :hint="__('app.setup.withholding_hint')" />
                        <x-toggle wire:model="auto_stamp_duty" :label="__('app.setup.stamp_toggle')" :hint="__('app.setup.stamp_hint')" />
                    </div>
                @endif

                <div class="flex items-center justify-between gap-3 pt-2">
                    @if ($step > 1)
                        <button
                            wire:click="previous"
                            type="button"
                            class="inline-flex h-12 items-center justify-center rounded-lg border border-border bg-white px-5 text-sm font-semibold text-content transition-[background-color,border-color] duration-150 hover:border-border-strong hover:bg-surface-muted focus:outline-none focus:ring-3 focus:ring-primary/15"
                        >
                            {{ __('app.setup.back') }}
                        </button>
                    @else
                        <div></div>
                    @endif

                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="next"
                        class="inline-flex h-12 items-center justify-center gap-2 rounded-lg bg-primary px-5 text-sm font-semibold text-white transition-[background-color,transform,box-shadow] duration-150 hover:bg-primary-hover active:translate-y-px focus:outline-none focus:ring-3 focus:ring-primary/20 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <span wire:loading.remove wire:target="next">{{ $step < 3 ? __('app.setup.next') : __('app.setup.complete') }}</span>
                        <span wire:loading wire:target="next" class="inline-flex items-center gap-2" role="status">
                            <span class="size-4 animate-spin rounded-full border-2 border-white/35 border-t-white" aria-hidden="true"></span>
                            <span>{{ $step < 3 ? __('app.setup.next_loading') : __('app.setup.complete_loading') }}</span>
                        </span>
                    </button>
                </div>
            </form>
        </section>

        <aside class="relative hidden overflow-hidden bg-sidebar-background p-10 text-sidebar-text lg:flex lg:flex-col lg:p-14">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_92%_10%,rgba(109,99,208,0.32),transparent_29%),radial-gradient(circle_at_16%_90%,rgba(109,99,208,0.17),transparent_36%)]" aria-hidden="true"></div>
            <div class="absolute inset-x-0 top-0 h-px bg-white/15" aria-hidden="true"></div>

            <img src="{{ asset('brand/logo-white.svg') }}" alt="Fatturino" class="relative h-9 w-auto self-start">

            <div class="relative mt-auto max-w-md">
                <p class="text-sm font-semibold text-indigo-200">{{ __('app.setup.aside_eyebrow') }}</p>
                <h2 class="mt-3 text-3xl font-semibold tracking-tight text-white">{{ __('app.setup.aside_title') }}</h2>
                <p class="mt-4 max-w-sm text-sm leading-6 text-sidebar-muted">{{ __('app.setup.aside_lead') }}</p>

                <div class="mt-10 grid grid-cols-3 gap-3 border-t border-white/10 pt-6 text-sm">
                    <div>
                        <p class="font-semibold text-white">{{ __('app.setup.step_labels')[0] }}</p>
                        <p class="mt-1 text-sidebar-muted">{{ __('app.setup.aside_account') }}</p>
                    </div>
                    <div>
                        <p class="font-semibold text-white">{{ __('app.setup.step_labels')[1] }}</p>
                        <p class="mt-1 text-sidebar-muted">{{ __('app.setup.aside_company') }}</p>
                    </div>
                    <div>
                        <p class="font-semibold text-white">{{ __('app.setup.step_labels')[2] }}</p>
                        <p class="mt-1 text-sidebar-muted">{{ __('app.setup.aside_billing') }}</p>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</main>
