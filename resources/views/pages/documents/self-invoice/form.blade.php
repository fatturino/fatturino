<?php

use App\Actions\SaveSelfInvoice;
use App\Enums\VatRate;
use App\Models\Contact;
use App\Models\SelfInvoice;
use App\Services\DocumentEventRecorder;
use App\Services\DocumentSequenceResolver;
use App\Services\PostHogTelemetryService;
use App\Settings\CompanySettings;
use App\Support\FiscalRegimePolicy;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::app')] class extends Component {
    public ?SelfInvoice $invoice = null;

    public int|string $contact_id = '';

    /** @var array<int, array{id: int, name: string, subtitle: string|null}> */
    public array $contactOptions = [];

    public ?string $numberPreview = null;

    public string $date = '';

    public string $due_date = '';

    public string $document_type = 'TD17';

    public string $related_invoice_number = '';

    public string $related_invoice_date = '';

    public string $notes = '';

    public array $lines = [];

    public string $tab = 'data';

    public function mount(?SelfInvoice $selfInvoice = null): void
    {
        $settings = app(CompanySettings::class);
        abort_unless(FiscalRegimePolicy::supportsSelfInvoices($settings->company_fiscal_regime, $settings->rf19_self_invoices_enabled), 403);
        $selfInvoice = $selfInvoice?->exists
            ? SelfInvoice::query()->find($selfInvoice->id)
            : null;
        $this->invoice = $selfInvoice?->load(['lines', 'reversalOf', 'activeSdiSubmission', 'events' => fn ($query) => $query->latest('occurred_at')]);
        $this->date = now()->toDateString();
        $this->contactOptions = Contact::query()->orderBy('name')->get(['id', 'name', 'vat_number'])
            ->map(fn (Contact $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'subtitle' => $c->vat_number ? __('app.documents.form.vat_subtitle', ['number' => $c->vat_number]) : null,
            ])->toArray();
        if ($selfInvoice) {
            foreach (['contact_id', 'document_type', 'related_invoice_number', 'notes'] as $field) {
                $this->{$field} = (string) ($selfInvoice->{$field} ?? '');
            }
            $this->date = $selfInvoice->date->toDateString();
            $this->due_date = $selfInvoice->due_date?->toDateString() ?? '';
            $this->related_invoice_date = $selfInvoice->related_invoice_date?->toDateString() ?? '';
            $this->lines = $selfInvoice->lines->map(fn ($line) => $this->lineState(['key' => (string) $line->id, 'description' => $line->description, 'quantity' => $line->quantity, 'unit_of_measure' => $line->unit_of_measure, 'unit_price' => $line->unit_price / 100, 'vat_rate' => $line->vat_rate->value]))->all();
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

    public function updatedDate(): void
    {
        $this->refreshNumberPreview();
    }

    public function save(SaveSelfInvoice $saveSelfInvoice): mixed
    {
        if ($this->readOnly) {
            $this->addError('invoice', __('app.self_invoices.not_editable'));

            return null;
        }
        $payload = $this->validate($this->rules());
        $saved = $this->invoice ? $saveSelfInvoice->update($this->invoice, $payload) : $saveSelfInvoice->create($payload);
        if (! $this->invoice) {
            app(DocumentEventRecorder::class)->created($saved);
            app(PostHogTelemetryService::class)->capture('self_invoice_created', app(PostHogTelemetryService::class)->documentProperties($saved), auth()->user());
        }
        session()->flash('success', $this->invoice ? __('app.self_invoices.updated') : __('app.self_invoices.created'));

        return $this->redirectRoute('self-invoices.index', navigate: true);
    }

    public function getReadOnlyProperty(): bool
    {
        return $this->invoice && ($this->invoice->reversal_of_id !== null || ! $this->invoice->isSdiEditable() || $this->invoice->date->year < now()->year);
    }

    public function getNetTotalProperty(): float
    {
        return round(array_sum(array_map($this->lineTotal(...), $this->lines)), 2);
    }

    public function getVatTotalProperty(): float
    {
        return round(array_sum(array_map(fn ($line) => $this->lineTotal($line) * $this->vatPercent($line['vat_rate'] ?? '') / 100, $this->lines)), 2);
    }

    public function getGrossTotalProperty(): float
    {
        return $this->netTotal + $this->vatTotal;
    }

    private function rules(): array
    {
        $rules = ['contact_id' => 'required|exists:contacts,id', 'date' => 'required|date', 'due_date' => 'nullable|date', 'document_type' => 'required|in:TD17,TD18,TD19,TD28,TD29', 'related_invoice_number' => 'required|string|max:20', 'related_invoice_date' => 'required|date', 'notes' => 'nullable|string', 'lines' => 'required|array|min:1', 'lines.*.description' => 'required|string', 'lines.*.quantity' => 'required|numeric|min:0.01', 'lines.*.unit_of_measure' => 'nullable|string', 'lines.*.unit_price' => 'required|numeric|min:0', 'lines.*.vat_rate' => 'required|string'];

        return $rules;
    }

    private function emptyLine(): array
    {
        return $this->lineState(['key' => (string) str()->uuid(), 'description' => '', 'quantity' => '1', 'unit_of_measure' => '', 'unit_price' => '0.00', 'vat_rate' => 'R22']);
    }

    private function refreshNumberPreview(): void
    {
        $this->numberPreview = $this->invoice?->number ?? app(DocumentSequenceResolver::class)->resolve('self_invoice')->getFormattedNumber((int) substr($this->date, 0, 4));
    }

    private function lineState(array $line): array
    {
        return [...$line, 'quantity' => (string) $line['quantity'], 'unit_of_measure' => $line['unit_of_measure'] ?? '', 'unit_price' => number_format((float) $line['unit_price'], 2, '.', ''), 'details_enabled' => $line['quantity'] != 1 || ($line['unit_of_measure'] ?? '') !== ''];
    }

    private function lineTotal(array $line): float
    {
        return max(0, (float) ($line['quantity'] ?: 0)) * (float) ($line['unit_price'] ?: 0);
    }

    private function vatPercent(string $value): float
    {
        return VatRate::tryFrom($value)?->percent() ?? 0;
    }

    /**
     * @return array<string, string>
     */
    public function documentTypeOptions(): array
    {
        return __('app.documents.form.self_invoice.td_types');
    }
};
?>

<x-slot:header><div><p class="text-xs font-medium text-content-muted">{{ __('app.documents.form.self_invoice.eyebrow') }}</p><h1 class="text-lg font-semibold text-content">{{ $invoice?->reversal_of_id ? __('app.documents.form.self_invoice.header_reversal') : ($invoice ? __('app.documents.form.self_invoice.header_edit') : __('app.documents.form.self_invoice.header_new')) }}</h1></div></x-slot:header>
<section class="mx-auto max-w-7xl space-y-6 pb-24">
    @if(session('success'))<div class="rounded-md border border-success/20 bg-success-bg p-4 text-sm text-success">{{ session('success') }}</div>@endif
    @if($invoice?->reversalOf)<div class="rounded-md border border-info/20 bg-info-bg p-4 text-sm text-info">{{ __('app.documents.form.self_invoice.reversal_banner_before', ['number' => $invoice->reversalOf->number, 'date' => $invoice->reversalOf->date->format('d/m/Y')]) }}<x-app-link href="{{ route('self-invoices.index') }}" class="font-semibold underline underline-offset-2">{{ __('app.documents.form.self_invoice.reversal_banner_link') }}</x-app-link>{{ __('app.documents.form.self_invoice.reversal_banner_after') }}</div>@endif
    @if($this->readOnly)<div class="rounded-md border border-warning/20 bg-warning-bg p-4 text-sm text-warning">{{ __('app.self_invoices.not_editable') }}</div>@endif
    <x-documents.sdi-submission-warning :submission="$invoice?->activeSdiSubmission" />
    @error('invoice')<div class="rounded-md border border-danger/20 bg-danger-bg p-4 text-sm text-danger">{{ $message }}</div>@enderror
    <form wire:submit="save" x-data="{ dirty: false, tab: @entangle('tab'), tabs: ['data', 'notes' @if($invoice), 'history' @endif], selectTab(nextTab) { this.tab = nextTab; this.$nextTick(() => document.getElementById('self-invoice-tab-' + nextTab)?.focus()); }, moveTab(step) { this.selectTab(this.tabs[(this.tabs.indexOf(this.tab) + step + this.tabs.length) % this.tabs.length]); } }" @beforeunload.window="if (dirty) { $event.preventDefault(); $event.returnValue = ''; }" @input="dirty = true" @change="dirty = true" @sales-line-added.window="$nextTick(() => document.getElementById('sales-line-' + $event.detail.key + '-description')?.focus())" @sales-line-removed.window="$nextTick(() => document.getElementById('sales-line-' + $event.detail.key + '-description')?.focus())" class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-6">
        <article class="rounded-xl border border-border bg-white p-5 sm:p-6">
            <x-documents.invoice-form.data-section variant="sales-editor">
                <div class="flex items-start justify-between gap-4"><div><h2 class="text-base font-semibold text-content">{{ __('app.documents.form.self_invoice.section_title') }}</h2><p class="mt-1 text-sm text-content-muted">{{ __('app.documents.form.self_invoice.section_subtitle') }}</p></div><x-badge :value="$invoice?->status?->label() ?? __('app.self_invoices.status_draft')" variant="neutral" /></div>
                <div class="tabs tabs-border mt-5 border-b border-border" role="tablist" aria-label="{{ __('app.documents.form.self_invoice.tabs_aria') }}">@foreach(['data' => __('app.documents.form.self_invoice.tab_data'), 'notes' => __('app.documents.form.tab_notes')] as $key => $label)<button id="self-invoice-tab-{{ $key }}" type="button" role="tab" @click="selectTab('{{ $key }}')" @keydown.right.prevent="moveTab(1)" @keydown.left.prevent="moveTab(-1)" @keydown.home.prevent="selectTab('data')" @keydown.end.prevent="selectTab(tabs[tabs.length - 1])" :aria-selected="tab === '{{ $key }}'" :tabindex="tab === '{{ $key }}' ? 0 : -1" aria-controls="self-invoice-panel-{{ $key }}" :class="tab === '{{ $key }}' ? 'border-primary text-primary' : 'border-transparent text-content-muted hover:text-content'" class="-mb-px border-b-2 px-3 py-3 text-sm font-medium transition-colors">{{ $label }}</button>@endforeach @if($invoice)<button id="self-invoice-tab-history" type="button" role="tab" @click="selectTab('history')" @keydown.right.prevent="moveTab(1)" @keydown.left.prevent="moveTab(-1)" @keydown.home.prevent="selectTab('data')" @keydown.end.prevent="selectTab(tabs[tabs.length - 1])" :aria-selected="tab === 'history'" :tabindex="tab === 'history' ? 0 : -1" aria-controls="self-invoice-panel-history" :class="tab === 'history' ? 'border-primary text-primary' : 'border-transparent text-content-muted hover:text-content'" class="-mb-px border-b-2 px-3 py-3 text-sm font-medium transition-colors">{{ __('app.documents.form.tab_history') }}</button>@endif</div>
                <section id="self-invoice-panel-data" role="tabpanel" aria-labelledby="self-invoice-tab-data" class="space-y-5 pt-5" x-show="tab === 'data'"><x-documents.invoice-form.data-fields><label class="text-sm font-semibold">{{ __('app.self_invoices.supplier') }} *<x-select wire:model="contact_id" :disabled="$this->readOnly" :options="$contactOptions" searchable :searchPlaceholder="__('app.documents.form.search_contact')" />@error('contact_id')<span class="text-xs text-danger">{{ $message }}</span>@enderror</label><div class="text-sm font-semibold">{{ __('app.invoices.number') }}<div class="mt-1 h-11 rounded-md border border-border-light bg-surface-muted px-3 py-3 text-sm font-normal">{{ $numberPreview ?? __('app.documents.form.configure_sequence') }}</div></div><label class="text-sm font-semibold">{{ __('app.self_invoices.document_type') }} *<x-select wire:model="document_type" :disabled="$this->readOnly" :options="$this->documentTypeOptions()" /></label><x-date-picker :label="__('app.invoices.date')" wire:model.live="date" :required="true" :disabled="$this->readOnly" /><x-date-picker :label="__('app.invoices.due_date')" wire:model="due_date" :disabled="$this->readOnly" /></x-documents.invoice-form.data-fields><section class="rounded-lg border border-primary/20 bg-primary/5 p-4 sm:p-5" aria-labelledby="related-invoice-heading"><div class="flex flex-wrap items-start justify-between gap-2"><div><h3 id="related-invoice-heading" class="text-sm font-semibold text-content">{{ __('app.documents.form.self_invoice.related_section_title') }}</h3><p class="mt-1 text-sm text-content-muted">{{ __('app.documents.form.self_invoice.related_section_subtitle') }}</p></div><span class="rounded-full bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary">{{ __('app.documents.form.self_invoice.related_both_required') }}</span></div><div class="mt-4 grid gap-4 sm:grid-cols-2"><label class="text-sm font-semibold text-content">{{ __('app.documents.form.self_invoice.related_number') }} <span aria-hidden="true">*</span><span class="sr-only"> obbligatorio</span><input wire:model="related_invoice_number" @disabled($this->readOnly) aria-describedby="related-invoice-number-error" class="mt-1 h-11 w-full rounded-lg border border-border-strong bg-white px-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"></label><x-date-picker :label="__('app.documents.form.self_invoice.related_date')" wire:model="related_invoice_date" :required="true" :disabled="$this->readOnly" />@error('related_invoice_number')<p id="related-invoice-number-error" class="-mt-2 text-xs text-danger sm:col-span-2">{{ $message }}</p>@enderror</div></section></section>
                <section id="self-invoice-panel-notes" role="tabpanel" aria-labelledby="self-invoice-tab-notes" x-show="tab === 'notes'" x-cloak class="pt-5"><label class="text-sm font-semibold">{{ __('app.invoices.notes_label') }}<textarea wire:model="notes" @disabled($this->readOnly) rows="5" class="mt-1 w-full rounded-md border border-border px-3 py-2 text-sm"></textarea></label></section>
                @if($invoice)<section id="self-invoice-panel-history" role="tabpanel" aria-labelledby="self-invoice-tab-history" x-show="tab === 'history'" x-cloak class="pt-5"><x-documents.document-history :events="$invoice->events" /></section>@endif
            </x-documents.invoice-form.data-section>
        </article>
            <x-documents.invoice-form.lines :title="__('app.documents.form.self_invoice.lines_title')" :read-only="$this->readOnly">
                @foreach($lines as $index => $line)<x-documents.invoice-form.line :line="$line" :index="$index" :lines-count="count($lines)" :read-only="$this->readOnly" :line-total="$this->lineTotal($line)" :has-discount="false" :vat-disabled="false" />@endforeach
            </x-documents.invoice-form.lines>
        </div>
        <aside class="space-y-4">
            <x-documents.invoice-form.totals :net-total="$this->netTotal" :vat-total="$this->vatTotal" :gross-total="$this->grossTotal" :net-due="$this->grossTotal" :note="__('app.documents.form.self_invoice.paid_note')" />
            <x-documents.invoice-form.action-bar variant="sales-editor" cancel-route="self-invoices.index" :submit-label="$invoice ? __('app.documents.form.self_invoice.update') : __('app.documents.form.self_invoice.create')" :read-only="$this->readOnly" :net-due="$this->grossTotal" />
        </aside>
    </form>
</section>
