<?php

use App\Contracts\EnvironmentCapabilities;
use App\Enums\FundType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentTerms;
use App\Enums\VatPayability;
use App\Enums\VatRate;
use App\Settings\CompanySettings;
use App\Settings\InvoiceSettings;
use App\Support\FiscalRegimePolicy;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::app')] class extends Component {
    public string $default_vat_rate = '';

    public bool $withholding_tax_enabled = false;

    public string $withholding_tax_percent = '20.00';

    public bool $fund_enabled = false;

    public string $fund_type = '';

    public string $fund_percent = '4.00';

    public string $fund_vat_rate = '';

    public bool $fund_has_deduction = false;

    public bool $auto_stamp_duty = false;

    public string $stamp_duty_threshold = '77.47';

    public string $default_payment_method = '';

    public string $default_payment_terms = '';

    public string $default_bank_name = '';

    public string $default_bank_iban = '';

    public string $default_vat_payability = 'I';

    public bool $default_split_payment = false;

    public string $default_notes = '';

    public string $fiscalRegime = 'RF01';

    public function mount(InvoiceSettings $settings, CompanySettings $company): void
    {
        foreach (array_keys($this->rules()) as $field) {
            $value = $settings->{$field} ?? null;
            $this->{$field} = $value instanceof BackedEnum ? $value->value : ($value ?? (is_bool($this->{$field}) ? false : ''));
        }
        $this->fiscalRegime = $company->company_fiscal_regime;
        if ($this->isRf19()) {
            $this->applyRf19Restrictions();
        }
    }

    public function save(InvoiceSettings $settings): void
    {
        $this->ensureAllowed();
        if ($this->isRf19()) {
            $this->applyRf19Restrictions();
        }
        $payload = FiscalRegimePolicy::normalizeInvoiceSettingsPayload($this->validate(), $this->fiscalRegime);
        $payload['default_vat_rate'] = filled($payload['default_vat_rate']) ? VatRate::from($payload['default_vat_rate']) : null;
        $payload['fund_vat_rate'] = filled($payload['fund_vat_rate']) ? VatRate::from($payload['fund_vat_rate']) : null;
        $settings->fill($payload);
        $settings->save();
        session()->flash('success', __('app.settings.invoice.saved'));
    }

    protected function rules(): array
    {
        return ['default_vat_rate' => ['nullable', Rule::in(array_column(VatRate::options(), 'id'))], 'withholding_tax_enabled' => 'boolean', 'withholding_tax_percent' => 'nullable|string', 'fund_enabled' => 'boolean', 'fund_type' => 'nullable|string', 'fund_percent' => 'nullable|string', 'fund_vat_rate' => ['nullable', Rule::in(array_column(VatRate::options(), 'id'))], 'fund_has_deduction' => 'boolean', 'auto_stamp_duty' => 'boolean', 'stamp_duty_threshold' => 'nullable|string', 'default_payment_method' => 'nullable|string', 'default_payment_terms' => 'nullable|string', 'default_bank_name' => 'nullable|string', 'default_bank_iban' => 'nullable|string', 'default_vat_payability' => ['nullable', Rule::in(array_column(VatPayability::options(), 'id'))], 'default_split_payment' => 'boolean', 'default_notes' => 'nullable|string'];
    }

    public function vatRates(): array
    {
        return $this->isRf19() ? array_values(array_filter(VatRate::options(), fn (array $rate) => $rate['id'] === FiscalRegimePolicy::FORFETTARIO_VAT_RATE)) : VatRate::options();
    }

    public function isRf19(): bool
    {
        return $this->fiscalRegime === 'RF19';
    }

    public function paymentMethods(): array
    {
        return PaymentMethod::options();
    }

    public function paymentTerms(): array
    {
        return PaymentTerms::options();
    }

    public function fundTypes(): array
    {
        return FundType::options();
    }

    public function vatPayabilityOptions(): array
    {
        return VatPayability::options();
    }

    private function applyRf19Restrictions(): void
    {
        $this->withholding_tax_enabled = false;
        $this->default_split_payment = false;
        $this->default_vat_payability = 'I';
    }

    private function ensureAllowed(): void
    {
        abort_unless(app(EnvironmentCapabilities::class)->can('edit-invoice-settings'), 403, __('app.flash.capability_denied'));
    }
};
?>

<x-slot:header><div><p class="text-xs font-bold uppercase tracking-[.12em] text-content-muted">{{ __('app.settings.invoice.page_eyebrow') }}</p><h1 class="text-lg font-bold text-content">{{ __('app.settings.invoice.page_title') }}</h1></div></x-slot:header>

@php($canEdit = app(EnvironmentCapabilities::class)->can('edit-invoice-settings'))

<section class="space-y-6">
    <form wire:submit="save" class="max-w-6xl space-y-6">
        @if(session('success'))
            <x-alert variant="success">{{ session('success') }}</x-alert>
        @endif

        <fieldset @disabled(! $canEdit) class="grid gap-6 lg:grid-cols-2" @class(['select-none opacity-70' => ! $canEdit])>
            <x-settings.panel :title="__('app.settings.invoice.defaults_section')">
                <div class="space-y-4">
                    <x-select :label="__('app.settings.invoice.default_vat_rate')" wire:model="default_vat_rate" :disabled="! $canEdit" :options="$this->vatRates()" />
                </div>
            </x-settings.panel>

            @if(! $this->isRf19())
                <x-settings.panel :title="__('app.settings.invoice.withholding_section')">
                    <div class="space-y-4">
                        <x-toggle wire:model.live="withholding_tax_enabled" :disabled="! $canEdit" :label="__('app.settings.invoice.withholding_enable')" />
                        @if($withholding_tax_enabled)
                            <x-settings.input wire:model="withholding_tax_percent" :disabled="! $canEdit" type="number" :label="__('app.settings.invoice.percent_label')" />
                        @endif
                    </div>
                </x-settings.panel>
            @endif

            <x-settings.panel :title="__('app.settings.invoice.fund_section')">
                <div class="space-y-4">
                    <x-toggle wire:model.live="fund_enabled" :disabled="! $canEdit" :label="__('app.settings.invoice.fund_enable')" />
                    @if($fund_enabled)
                        <div class="space-y-4 border-t border-border-light pt-4">
                            <x-select :label="__('app.settings.invoice.fund_type_label')" wire:model="fund_type" :disabled="! $canEdit" :options="$this->fundTypes()" />
                            <x-settings.input wire:model="fund_percent" :disabled="! $canEdit" type="number" :label="__('app.settings.invoice.percent_label')" />
                            <x-select :label="__('app.settings.invoice.fund_vat_label')" wire:model="fund_vat_rate" :disabled="! $canEdit" :options="$this->vatRates()" />
                            <x-toggle wire:model="fund_has_deduction" :disabled="! $canEdit" :label="__('app.settings.invoice.fund_deduction')" />
                        </div>
                    @endif
                </div>
            </x-settings.panel>

            <x-settings.panel :title="__('app.settings.invoice.stamp_duty_section')">
                <div class="space-y-4">
                    <x-toggle wire:model.live="auto_stamp_duty" :disabled="! $canEdit" :label="__('app.settings.invoice.stamp_auto')" />
                    @if($auto_stamp_duty)
                        <div class="border-t border-border-light pt-4">
                            <x-settings.input wire:model="stamp_duty_threshold" :disabled="! $canEdit" type="number" :label="__('app.settings.invoice.stamp_threshold')" />
                        </div>
                    @endif
                </div>
            </x-settings.panel>

            <x-settings.panel :title="__('app.settings.invoice.payments_section')">
                <div class="space-y-4">
                    <x-select :label="__('app.settings.invoice.payment_method_label')" wire:model="default_payment_method" :disabled="! $canEdit" :options="$this->paymentMethods()" />
                    <x-select :label="__('app.settings.invoice.payment_terms_label')" wire:model="default_payment_terms" :disabled="! $canEdit" :options="$this->paymentTerms()" />
                    <x-settings.input wire:model="default_bank_name" :disabled="! $canEdit" :label="__('app.settings.invoice.default_bank_name')" />
                    <x-settings.input wire:model="default_bank_iban" :disabled="! $canEdit" :label="__('app.settings.invoice.default_iban')" />
                </div>
            </x-settings.panel>

            <x-settings.panel :title="__('app.settings.invoice.vat_and_notes')">
                <div class="space-y-4">
                    <x-select :label="__('app.settings.invoice.vat_payability_label')" wire:model="default_vat_payability" :disabled="$this->isRf19() || ! $canEdit" :options="$this->vatPayabilityOptions()" />
                    @if(! $this->isRf19())
                        <x-toggle wire:model="default_split_payment" :disabled="! $canEdit" :label="__('app.settings.invoice.split_payment_default')" />
                    @endif
                    <x-textarea wire:model="default_notes" :disabled="! $canEdit" :label="__('app.settings.invoice.notes_label')" :rows="3" />
                </div>
            </x-settings.panel>
        </fieldset>

        <div class="flex flex-col-reverse gap-3 border-t border-border-light pt-5 sm:flex-row sm:items-center">
            @if($canEdit)
                <x-button type="submit" :label="__('app.settings.invoice.save_settings')" size="cta" spinner="save" />
            @else
                <p class="text-sm text-content-muted">{{ __('app.settings.invoice.readonly_configuration') }}</p>
            @endif
        </div>
    </form>
</section>
