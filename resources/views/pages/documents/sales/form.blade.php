<?php

use App\Actions\SaveSalesInvoice;
use App\Enums\VatRate;
use App\Models\Contact;
use App\Models\SalesInvoice;
use App\Services\DocumentEventRecorder;
use App\Services\DocumentSequenceResolver;
use App\Services\PostHogTelemetryService;
use App\Settings\CompanySettings;
use App\Settings\InvoiceSettings;
use Livewire\Attributes\Layout;
use Livewire\Component;

use App\Enums\PaymentMethod;
use App\Enums\PaymentTerms;
use App\Enums\SalesDocumentType;

new #[Layout('layouts::app')] class extends Component {
    public ?SalesInvoice $invoice = null;

    public int|string $contact_id = '';

    /** @var array<int, array{id: int, name: string, subtitle: string|null}> */
    public array $contactOptions = [];

    public ?string $numberPreview = null;

    public string $date = '';

    public ?string $due_date = '';

    public string $document_type = 'TD01';

    public string $notes = '';

    public string $payment_method = '';

    public string $payment_terms = '';

    public string $bank_name = '';

    public string $bank_iban = '';

    public bool $withholding_tax_enabled = false;

    public string $withholding_tax_percent = '20.00';

    public bool $fund_enabled = false;

    public string $fund_type = '';

    public string $fund_percent = '4.00';

    public string $fund_vat_rate = '';

    public bool $fund_has_deduction = false;

    public bool $stamp_duty_applied = false;

    public bool $stamp_duty_charged_to_customer = true;

    public bool $split_payment = false;

    public string $vat_payability = 'I';

    public array $lines = [];

    public string $tab = 'data';

    public function mount(?SalesInvoice $invoice = null): void
    {
        $invoice = $invoice?->exists
            ? SalesInvoice::query()->find($invoice->id)
            : null;
        $this->invoice = $invoice?->load(['lines', 'activeSdiSubmission', 'events' => fn ($query) => $query->latest('occurred_at')]);
        $settings = app(InvoiceSettings::class);
        $this->date = now()->toDateString();
        $this->contactOptions = Contact::query()->orderBy('name')->get(['id', 'name', 'vat_number'])
            ->map(fn (Contact $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'subtitle' => $c->vat_number ? __('app.documents.form.vat_subtitle', ['number' => $c->vat_number]) : null,
            ])->toArray();
        $this->notes = $settings->default_notes ?? '';
        $this->payment_method = (string) ($settings->default_payment_method ?? '');
        $this->payment_terms = (string) ($settings->default_payment_terms ?? '');
        $this->bank_name = (string) ($settings->default_bank_name ?? '');
        $this->bank_iban = (string) ($settings->default_bank_iban ?? '');
        $this->withholding_tax_enabled = (bool) $settings->withholding_tax_enabled;
        $this->withholding_tax_percent = (string) $settings->withholding_tax_percent;
        $this->fund_enabled = (bool) $settings->fund_enabled;
        $this->fund_type = (string) ($settings->fund_type ?? '');
        $this->fund_percent = (string) $settings->fund_percent;
        $this->fund_vat_rate = (string) ($settings->fund_vat_rate?->value ?? '');
        $this->fund_has_deduction = (bool) $settings->fund_has_deduction;
        $this->stamp_duty_applied = (bool) $settings->auto_stamp_duty;
        $this->vat_payability = (string) ($settings->default_vat_payability ?? 'I');
        $this->split_payment = (bool) $settings->default_split_payment;
        if ($this->isRf19()) {
            $this->withholding_tax_enabled = false;
            $this->split_payment = false;
            $this->vat_payability = 'I';
        }
        if ($invoice) {
            foreach (['contact_id', 'document_type', 'notes', 'payment_method', 'payment_terms', 'bank_name', 'bank_iban', 'withholding_tax_percent', 'fund_type', 'fund_percent', 'fund_vat_rate', 'vat_payability'] as $field) {
                $this->{$field} = (string) ($invoice->{$field} ?? '');
            }
            foreach (['withholding_tax_enabled', 'fund_enabled', 'fund_has_deduction', 'stamp_duty_applied', 'stamp_duty_charged_to_customer', 'split_payment'] as $field) {
                $this->{$field} = (bool) $invoice->{$field};
            }
            $this->date = $invoice->date->toDateString();
            $this->due_date = $invoice->due_date?->toDateString() ?? '';
            $this->lines = $invoice->lines->map(fn ($line) => ['key' => (string) $line->id, 'description' => $line->description, 'quantity' => (string) $line->quantity, 'unit_of_measure' => $line->unit_of_measure ?? '', 'unit_price' => number_format($line->unit_price / 100, 2, '.', ''), 'discount_percent' => $line->discount_percent ?? '', 'vat_rate' => $line->vat_rate->value, 'details_enabled' => $line->quantity != 1 || $line->unit_of_measure !== '' || $line->discount_percent !== null, 'discount_enabled' => $line->discount_percent !== null])->all();
        }
        if ($this->isRf19()) {
            $this->withholding_tax_enabled = false;
        }
        $this->lines = $this->lines ?: [$this->emptyLine()];
        $this->refreshNumberPreview();
    }

    public function addLine(): void
    {
        $this->lines[] = $this->emptyLine();
        $this->dispatch('sales-line-added', key: $this->lines[array_key_last($this->lines)]['key']);
    }

    public function removeLine(int $index): void
    {
        if (count($this->lines) > 1) {
            array_splice($this->lines, $index, 1);
            $nextIndex = min($index, count($this->lines) - 1);
            $this->dispatch('sales-line-removed', key: $this->lines[$nextIndex]['key']);
        }
    }

    public function toggleLineDetails(int $index): void
    {
        $this->lines[$index]['details_enabled'] = ! ($this->lines[$index]['details_enabled'] ?? false);
    }

    public function toggleLineDiscount(int $index): void
    {
        $enabled = ! ($this->lines[$index]['discount_enabled'] ?? false);
        $this->lines[$index]['discount_enabled'] = $enabled;
        if (! $enabled) {
            $this->lines[$index]['discount_percent'] = '';

            return;
        }
        $this->dispatch('sales-line-discount-enabled', key: $this->lines[$index]['key']);
    }

    public function updatedSplitPayment(): void
    {
        if ($this->split_payment) {
            $this->vat_payability = 'S';
        }
    }

    public function updatedDate(): void
    {
        $this->refreshNumberPreview();
    }

    public function updatedLines(): void
    {
        if ($this->isRf19()) {
            $this->stamp_duty_applied = $this->netTotal > 77.47;
        }
    }

    public function save(SaveSalesInvoice $saveSalesInvoice): mixed
    {
        if ($this->readOnly) {
            $this->addError('invoice', __('app.invoices.not_editable'));

            return null;
        }
        $this->due_date = trim((string) $this->due_date) === '' ? null : $this->due_date;
        $payload = $this->validate($this->rules());
        $invoice = $this->invoice ? $saveSalesInvoice->update($this->invoice, $payload) : $saveSalesInvoice->create($payload);
        if (! $this->invoice) {
            app(DocumentEventRecorder::class)->created($invoice);
        }
        app(PostHogTelemetryService::class)->capture($this->invoice ? 'sales_invoice_updated' : 'sales_invoice_created', app(PostHogTelemetryService::class)->documentProperties($invoice), auth()->user());
        session()->flash('success', $this->invoice ? __('app.invoices.updated') : __('app.invoices.created'));

        return $this->redirectRoute('sell-invoices.index', navigate: true);
    }

    public function getNetTotalProperty(): float
    {
        return round(array_sum(array_map(fn ($line) => $this->lineTotal($line), $this->lines)), 2);
    }

    public function getFundAmountProperty(): float
    {
        return $this->fund_enabled ? round($this->netTotal * ((float) $this->fund_percent / 100), 2) : 0;
    }

    public function getVatTotalProperty(): float
    {
        $linesVat = array_sum(array_map(fn ($line) => $this->lineTotal($line) * $this->vatPercent($line['vat_rate'] ?? '') / 100, $this->lines));
        $fundVat = $this->fundAmount * $this->vatPercent($this->fund_vat_rate) / 100;

        return round($linesVat + $fundVat, 2);
    }

    public function getStampDutyAmountProperty(): float
    {
        return $this->stamp_duty_applied ? 2.00 : 0.00;
    }

    public function getGrossTotalProperty(): float
    {
        return $this->netTotal + $this->fundAmount + $this->vatTotal;
    }

    public function getWithholdingAmountProperty(): float
    {
        return $this->withholding_tax_enabled ? round($this->netTotal * ((float) $this->withholding_tax_percent / 100), 2) : 0;
    }

    public function getSplitPaymentAmountProperty(): float
    {
        return $this->split_payment ? $this->vatTotal : 0;
    }

    public function getNetDueProperty(): float
    {
        return max(0, $this->grossTotal + ($this->stamp_duty_charged_to_customer ? $this->stampDutyAmount : 0) - $this->withholdingAmount - $this->splitPaymentAmount);
    }

    private function refreshNumberPreview(): void
    {
        $this->numberPreview = $this->invoice?->number ?? app(DocumentSequenceResolver::class)->resolve('sales')->getFormattedNumber((int) substr($this->date, 0, 4));
    }

    public function getReadOnlyProperty(): bool
    {
        return $this->invoice && (! $this->invoice->isSdiEditable() || $this->invoice->date->year < now()->year);
    }

    private function rules(): array
    {
        return ['contact_id' => 'required|exists:contacts,id', 'date' => 'required|date', 'due_date' => 'nullable|date', 'document_type' => 'required|string', 'notes' => 'nullable|string', 'withholding_tax_enabled' => 'boolean', 'withholding_tax_percent' => 'nullable|numeric|min:0|max:100', 'fund_enabled' => 'boolean', 'fund_type' => 'nullable|string', 'fund_percent' => 'nullable|numeric|min:0|max:100', 'fund_vat_rate' => 'nullable|string', 'fund_has_deduction' => 'boolean', 'stamp_duty_applied' => 'boolean', 'stamp_duty_charged_to_customer' => 'boolean', 'payment_method' => 'nullable|string', 'payment_terms' => 'nullable|string', 'bank_name' => 'nullable|string', 'bank_iban' => 'nullable|string', 'vat_payability' => 'required|string', 'split_payment' => 'boolean', 'lines' => 'required|array|min:1', 'lines.*.description' => 'required|string', 'lines.*.quantity' => 'required|numeric|min:0.01', 'lines.*.unit_of_measure' => 'nullable|string', 'lines.*.unit_price' => 'required|numeric|min:0', 'lines.*.discount_enabled' => 'boolean', 'lines.*.discount_percent' => 'nullable|numeric|min:0|max:100', 'lines.*.vat_rate' => 'required|string'];
    }

    private function emptyLine(): array
    {
        return ['key' => (string) str()->uuid(), 'description' => '', 'quantity' => '1', 'unit_of_measure' => '', 'unit_price' => '0.00', 'discount_percent' => '', 'vat_rate' => $this->isRf19() ? 'N2.2' : 'R22', 'details_enabled' => false, 'discount_enabled' => false];
    }

    public function isRf19(): bool
    {
        return app(CompanySettings::class)->company_fiscal_regime === 'RF19';
    }

    private function lineTotal(array $line): float
    {
        $discountPercent = ($line['discount_enabled'] ?? filled($line['discount_percent'] ?? null))
            ? (float) ($line['discount_percent'] ?: 0)
            : 0;

        return (float) ($line['quantity'] ?: 0) * (float) ($line['unit_price'] ?: 0) * (1 - $discountPercent / 100);
    }

    private function vatPercent(string $value): float
    {
        return VatRate::tryFrom($value)?->percent() ?? 0;
    }
};
?>

<x-slot:header>
    <div>
        <p class="text-xs font-medium text-content-muted">{{ __('app.documents.form.sales.eyebrow') }}</p>
        <h1 class="text-lg font-semibold text-content">{{ $invoice ? __('app.documents.form.sales.header_edit') : __('app.documents.form.sales.header_new') }}</h1>
    </div>
</x-slot:header>

@php
    $editorStatus = $invoice?->status?->label() ?? __('app.invoices.invoice_status_draft');
@endphp

<section class="mx-auto max-w-7xl space-y-6 pb-24">
    @if(session('success'))
        <div class="rounded-md border border-success/20 bg-success-bg p-4 text-sm text-success">{{ session('success') }}</div>
    @endif
    @if($this->readOnly)
        <div class="rounded-md border border-warning/20 bg-warning-bg p-4 text-sm text-warning">{{ __('app.invoices.not_editable') }}</div>
    @endif
    <x-documents.sdi-submission-warning :submission="$invoice?->activeSdiSubmission" />
    @error('invoice')<div class="rounded-md border border-danger/20 bg-danger-bg p-4 text-sm text-danger">{{ $message }}</div>@enderror

    <form wire:submit="save" x-data="{ dirty: false, tab: @entangle('tab'), tabs: ['data', 'payment', 'notes' @if($invoice), 'history' @endif], selectTab(nextTab) { this.tab = nextTab; this.$nextTick(() => document.getElementById('sales-tab-' + nextTab)?.focus()); }, moveTab(step) { this.selectTab(this.tabs[(this.tabs.indexOf(this.tab) + step + this.tabs.length) % this.tabs.length]); } }" @beforeunload.window="if (dirty) { $event.preventDefault(); $event.returnValue = ''; }" @input="dirty = true" @change="dirty = true" @sales-line-added.window="$nextTick(() => document.getElementById('sales-line-' + $event.detail.key + '-description')?.focus())" @sales-line-removed.window="$nextTick(() => document.getElementById('sales-line-' + $event.detail.key + '-description')?.focus())" @sales-line-discount-enabled.window="$nextTick(() => document.getElementById('sales-line-' + $event.detail.key + '-discount')?.focus())" class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-6">
            <article class="rounded-xl border border-border bg-white p-5 sm:p-6">
                <div class="flex items-start justify-between gap-4">
                    <div><h2 class="text-base font-semibold text-content">{{ __('app.documents.form.sales.section_title') }}</h2><p class="mt-1 text-sm text-content-muted">{{ __('app.documents.form.sales.section_subtitle') }}</p></div>
                    <x-badge :value="$editorStatus" variant="neutral" />
                </div>

                <div class="tabs tabs-border mt-5 border-b border-border" role="tablist" aria-label="{{ __('app.documents.form.sales.tabs_aria') }}">
                    @foreach(['data' => __('app.documents.form.sales.tab_data'), 'payment' => __('app.documents.form.tab_payment'), 'notes' => __('app.documents.form.tab_notes')] as $key => $label)
                        <button id="sales-tab-{{ $key }}" type="button" role="tab" @click="selectTab('{{ $key }}')" @keydown.right.prevent="moveTab(1)" @keydown.left.prevent="moveTab(-1)" @keydown.home.prevent="selectTab('data')" @keydown.end.prevent="selectTab(tabs[tabs.length - 1])" :aria-selected="tab === '{{ $key }}'" :tabindex="tab === '{{ $key }}' ? 0 : -1" aria-controls="sales-panel-{{ $key }}" :class="tab === '{{ $key }}' ? 'border-primary text-primary' : 'border-transparent text-content-muted hover:text-content'" class="-mb-px border-b-2 px-3 py-3 text-sm font-medium transition-colors">{{ $label }}</button>
                    @endforeach
                    @if($invoice)<button id="sales-tab-history" type="button" role="tab" @click="selectTab('history')" @keydown.right.prevent="moveTab(1)" @keydown.left.prevent="moveTab(-1)" @keydown.home.prevent="selectTab('data')" @keydown.end.prevent="selectTab(tabs[tabs.length - 1])" :aria-selected="tab === 'history'" :tabindex="tab === 'history' ? 0 : -1" aria-controls="sales-panel-history" :class="tab === 'history' ? 'border-primary text-primary' : 'border-transparent text-content-muted hover:text-content'" class="-mb-px border-b-2 px-3 py-3 text-sm font-medium transition-colors">{{ __('app.documents.form.tab_history') }}</button>@endif
                </div>

                <section id="sales-panel-data" role="tabpanel" aria-labelledby="sales-tab-data" x-show="tab === 'data'" class="pt-5">
                    <x-documents.invoice-form.data-fields>
                        <label class="text-sm font-semibold">{{ __('app.invoices.customer') }} *<x-select wire:model="contact_id" :disabled="$this->readOnly" :options="$contactOptions" searchable :searchPlaceholder="__('app.documents.form.search_contact')" />@error('contact_id')<span class="text-xs text-danger">{{ $message }}</span>@enderror</label>
                        <div class="text-sm font-semibold">{{ __('app.invoices.number') }}<div class="mt-1 h-11 rounded-md border border-border-light bg-surface-muted px-3 py-3 text-sm font-normal">{{ $numberPreview ?? __('app.documents.form.configure_sequence') }}</div></div>
                        <x-date-picker :label="__('app.invoices.date')" wire:model.live="date" :required="true" :disabled="$this->readOnly" />
                        <x-date-picker :label="__('app.invoices.due_date')" wire:model="due_date" :disabled="$this->readOnly" />
                        <label class="text-sm font-semibold">{{ __('app.invoices.document_type') }} *<x-select wire:model="document_type" :disabled="$this->readOnly" :options="SalesDocumentType::options()" /></label>
                    </x-documents.invoice-form.data-fields>
                </section>

                <section id="sales-panel-payment" role="tabpanel" aria-labelledby="sales-tab-payment" x-show="tab === 'payment'" x-cloak class="pt-5"><div class="grid gap-4 sm:grid-cols-2"><label class="text-sm font-semibold">{{ __('app.invoices.payment_method_label') }}<x-select wire:model="payment_method" :disabled="$this->readOnly" :options="PaymentMethod::options()" :placeholder="__('app.common.select')" /></label><label class="text-sm font-semibold">{{ __('app.invoices.payment_terms_label') }}<x-select wire:model="payment_terms" :disabled="$this->readOnly" :options="PaymentTerms::options()" :placeholder="__('app.common.select')" /></label><label class="text-sm font-semibold">{{ __('app.invoices.bank_name_label') }}<input wire:model="bank_name" @disabled($this->readOnly) class="mt-1 h-11 w-full rounded-md border border-border px-3 text-sm"></label><label class="text-sm font-semibold">{{ __('app.invoices.bank_iban_label') }}<input wire:model="bank_iban" @disabled($this->readOnly) class="mt-1 h-11 w-full rounded-md border border-border px-3 text-sm"></label></div></section>

                <section id="sales-panel-notes" role="tabpanel" aria-labelledby="sales-tab-notes" x-show="tab === 'notes'" x-cloak class="pt-5"><label class="text-sm font-semibold">{{ __('app.invoices.notes_label') }}<textarea wire:model="notes" @disabled($this->readOnly) rows="5" class="mt-1 w-full rounded-md border border-border px-3 py-2 text-sm"></textarea></label></section>

                @if($invoice)<section id="sales-panel-history" role="tabpanel" aria-labelledby="sales-tab-history" x-show="tab === 'history'" x-cloak class="pt-5"><x-documents.document-history :events="$invoice->events" /></section>@endif
            </article>

            <x-documents.invoice-form.lines :title="__('app.documents.form.sales.lines_title')" :read-only="$this->readOnly">
                @foreach($lines as $index => $line)<x-documents.invoice-form.line :line="$line" :index="$index" :lines-count="count($lines)" :read-only="$this->readOnly" :line-total="$this->lineTotal($line)" :has-discount="true" :vat-disabled="$this->isRf19()" />@endforeach
            </x-documents.invoice-form.lines>
        </div>

        <aside class="space-y-4">
            <x-documents.invoice-form.totals :net-total="$this->netTotal" :vat-total="$this->vatTotal" :net-due="$this->netDue" :fund-amount="$fund_enabled ? $this->fundAmount : 0" :fund-percent="$fund_enabled ? $fund_percent : null" :stamp-duty-amount="$stamp_duty_applied ? $this->stampDutyAmount : 0" :stamp-duty-label="__('app.documents.form.stamp_duty_prefix', ['party' => $stamp_duty_charged_to_customer ? __('app.documents.form.stamp_duty_on_customer') : __('app.documents.form.stamp_duty_on_supplier')])" :withholding-amount="$this->withholdingAmount" :withholding-percent="$withholding_tax_enabled ? $withholding_tax_percent : null" :split-payment-amount="$this->splitPaymentAmount" />
            <x-documents.invoice-form.action-bar variant="sales-editor" cancel-route="sell-invoices.index" :submit-label="$invoice ? __('app.documents.form.sales.update') : __('app.documents.form.sales.create')" :read-only="$this->readOnly" :net-due="$this->netDue" />
            <x-documents.invoice-form.fiscal-options variant="sales-editor" :read-only="$this->readOnly" :is-rf19="$this->isRf19()" :withholding="true" :fund="true" :stamp-duty="true" :split-payment="true" :stamp-duty-charged-to-customer="true" :withholding-enabled="$withholding_tax_enabled" :withholding-percent="$withholding_tax_percent" :fund-enabled="$fund_enabled" :fund-percent="$fund_percent" :stamp-duty-applied="$stamp_duty_applied" :stamp-duty-charged-to-customer="$stamp_duty_charged_to_customer" :split-payment-enabled="$split_payment" />
        </aside>
    </form>
</section>
