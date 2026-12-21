<?php

use App\Actions\DeleteUnconvertedProforma;
use App\Models\CreditNote;
use App\Models\ProformaInvoice;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\SelfInvoice;
use App\Settings\CompanySettings;
use App\Support\FiscalRegimePolicy;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::app')] class extends Component {
    use WithPagination;

    #[Locked]
    public string $type;

    #[Url(as: 'search', except: '')]
    public string $search = '';

    #[Url(as: 'status', except: '')]
    public string $status = '';

    #[Url(as: 'payment', except: '')]
    public string $payment = '';

    #[Url(as: 'month', except: null)]
    public ?int $month = null;

    #[Url(as: 'sort', except: 'date')]
    public string $sort = 'date';

    #[Url(as: 'direction', except: 'desc')]
    public string $direction = 'desc';

    #[Locked]
    public int $fiscalYear;

    public function mount(string $type): void
    {
        abort_unless(in_array($type, array_keys($this->definitions()), true), 404);
        if ($type === 'self') {
            $settings = app(CompanySettings::class);
            abort_unless(FiscalRegimePolicy::supportsSelfInvoices($settings->company_fiscal_regime, $settings->rf19_self_invoices_enabled), 403);
        }
        $this->type = $type;
        $this->fiscalYear = (int) session('fiscal_year', now()->year);
        $this->normalizeMonth();
    }

    public function updated($property): void
    {
        if ($property === 'month') {
            $this->normalizeMonth();
        }
        if (in_array($property, ['search', 'status', 'payment', 'month', 'sort', 'direction'], true)) {
            $this->resetPage();
        }
    }

    public function selectTab(string $value): void
    {
        if (in_array($value, ['unpaid', 'overdue'], true) && $this->hasPayments()) {
            $this->payment = $value;
            $this->status = '';
        } else {
            $this->status = $value;
            $this->payment = '';
        }
        $this->resetPage();
    }

    public function selectMonth(int $month): void
    {
        if ($this->type !== 'sales' || $month < 1 || $month > 12) {
            return;
        }
        $this->month = $this->month === $month ? null : $month;
        $this->resetPage();
    }

    public function sortBy(string $column): void
    {
        if (! in_array($column, ['number', 'date', 'due_date', 'total_gross'], true)) {
            return;
        }
        $this->direction = $this->sort === $column && $this->direction === 'asc' ? 'desc' : 'asc';
        $this->sort = $column;
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'status', 'payment', 'month');
        $this->resetPage();
    }

    public function deleteProforma(int $proformaId, DeleteUnconvertedProforma $deleteUnconvertedProforma): bool
    {
        abort_unless($this->type === 'proforma', 404);
        $deleted = $deleteUnconvertedProforma->execute(
            ProformaInvoice::query()->findOrFail($proformaId)
        );
        if (! $deleted) {
            $this->addError('proforma', __('app.documents.action_center.proforma_delete_blocked'));

            return false;
        }

        return true;
    }

    public function render()
    {
        $query = $this->query();
        $documents = (clone $query)
            ->orderBy(in_array($this->sort, ['number', 'date', 'due_date', 'total_gross'], true) ? $this->sort : 'date', $this->direction === 'asc' ? 'asc' : 'desc')
            ->paginate(15);
        $aggregates = $this->aggregates();
        $total = (int) $aggregates->total;
        $net = (int) $aggregates->net;
        $vat = (int) $aggregates->vat;
        $drafts = (int) $aggregates->drafts;
        $sent = (int) $aggregates->sent;
        $open = (int) ($aggregates->open ?? 0);
        $overdue = (int) ($aggregates->overdue ?? 0);
        $monthlyBreakdown = $this->type === 'sales' ? $this->monthlyBreakdown() : [];

        return view('pages::documents.index', compact('documents', 'total', 'net', 'vat', 'drafts', 'sent', 'open', 'overdue', 'monthlyBreakdown'));
    }

    public function title(): string
    {
        return $this->definition()['title'];
    }

    /**
     * @return list<array{month: int, invoice_count: int, revenue_net: int}>
     */
    public function monthlyBreakdown(): array
    {
        $months = array_map(
            static fn (int $month): array => [
                'month' => $month,
                'invoice_count' => 0,
                'revenue_net' => 0,
            ],
            range(1, 12)
        );
        if ($this->type !== 'sales') {
            return $months;
        }
        foreach ($this->baseQuery()->get(['date', 'total_gross', 'total_vat']) as $document) {
            $monthIndex = Carbon::parse($document->date)->month - 1;
            $months[$monthIndex]['invoice_count']++;
            $months[$monthIndex]['revenue_net'] += max(0, (int) ($document->total_gross ?? 0) - (int) ($document->total_vat ?? 0));
        }

        return $months;
    }

    public function definition(): array
    {
        return $this->definitions()[$this->type];
    }

    public function hasPayments(): bool
    {
        return $this->definition()['payments'];
    }

    public function showsPaymentStatus(mixed $document): bool
    {
        return $this->hasPayments() && ! ($this->type === 'self' && $document->reversal_of_id !== null);
    }

    public function isActive(string $value): bool
    {
        return $value === '' ? $this->status === '' && $this->payment === '' : ($value === 'unpaid' || $value === 'overdue' ? $this->payment === $value : $this->status === $value);
    }

    public function tabLabel(string $value): string
    {
        return __('app.documents.index.tabs.'.$value);
    }

    public function money(int|float|null $value): string
    {
        return '€ '.number_format(((int) $value) / 100, 2, ',', '.');
    }

    public function statusLabel(mixed $value): string
    {
        return match ($this->statusValue($value)) {
            'draft' => __('app.invoices.invoice_status_draft'),
            'generated' => __('app.documents.index.status.generated'),
            'xml_validated' => __('app.documents.index.status.xml_validated'),
            'sent' => __('app.invoices.invoice_status_sent'),
            'converted' => __('app.documents.index.status.converted'),
            'cancelled' => __('app.documents.index.status.cancelled'),
            'paid' => __('app.invoices.payment_status_paid'),
            'partial' => __('app.invoices.payment_status_partial'),
            'unpaid' => __('app.invoices.payment_status_unpaid'),
            'overdue' => __('app.invoices.payment_status_overdue'),
            'delivered' => __('app.documents.index.status.delivered'),
            'not_delivered' => __('app.documents.index.status.not_delivered'),
            'accepted' => __('app.documents.index.status.accepted'),
            'received' => __('app.documents.index.status.received'),
            'rejected' => __('app.documents.index.status.rejected'),
            'refused' => __('app.documents.index.status.refused'),
            'error' => __('app.documents.index.status.error'),
            default => $this->statusValue($value),
        };
    }

    public function statusTone(mixed $value): string
    {
        return match ($this->statusValue($value)) {
            'paid', 'sent', 'converted', 'delivered', 'accepted' => 'success',
            'overdue', 'rejected', 'refused', 'error', 'cancelled' => 'danger',
            'unpaid', 'partial', 'not_delivered' => 'warning',
            'draft', 'generated' => 'neutral',
            default => 'info',
        };
    }

    private function baseQuery(): Builder
    {
        $this->ensureAllowedType();
        $class = $this->definition()['model'];

        return $class::query()
            ->where('date', '>=', $this->fiscalYear.'-01-01')
            ->where('date', '<', ($this->fiscalYear + 1).'-01-01');
    }

    private function ensureAllowedType(): void
    {
        abort_unless(in_array($this->type, array_keys($this->definitions()), true), 404);
        if ($this->type === 'self') {
            $settings = app(CompanySettings::class);
            abort_unless(FiscalRegimePolicy::supportsSelfInvoices($settings->company_fiscal_regime, $settings->rf19_self_invoices_enabled), 403);
        }
    }

    private function query(): Builder
    {
        $query = $this->baseQuery()->with('contact:id,name,email');
        if ($this->type === 'self') {
            $query->with(['reversal', 'reversalOf']);
        }
        if ($this->supportsSdiSubmissionState()) {
            $query->with('activeSdiSubmission');
        }
        if ($this->hasPayments()) {
            $query->with('payments:id,fiscal_document_id,amount,paid_at,reference,notes,bank_name');
        }
        if ($this->search !== '') {
            $term = '%'.$this->search.'%';
            $query->where(fn ($q) => $q
                ->where('number', 'like', $term)
                ->orWhereHas('contact', fn ($c) => $c->where('name', 'like', $term)));
        }
        if ($this->status !== '') {
            $query->where('status', $this->status);
        }
        if ($this->payment !== '' && $this->hasPayments()) {
            if ($this->type === 'self') {
                $query->whereNull('reversal_of_id');
            }
            $this->payment === 'open'
                ? $query->whereIn('payment_status', ['unpaid', 'partial', 'overdue'])
                : $query->where('payment_status', $this->payment);
        }
        if ($this->type === 'sales' && $this->month !== null) {
            $monthStart = Carbon::create($this->fiscalYear, $this->month, 1)->startOfDay();
            $query->where('date', '>=', $monthStart->toDateString())
                ->where('date', '<', $monthStart->copy()->addMonth()->toDateString());
        }

        return $query;
    }

    private function normalizeMonth(): void
    {
        if ($this->type !== 'sales' || $this->month === null) {
            $this->month = null;

            return;
        }
        if ($this->month < 1 || $this->month > 12) {
            $this->month = null;
        }
    }

    private function supportsSdiSubmissionState(): bool
    {
        return in_array($this->type, ['sales', 'self', 'credit'], true);
    }

    private function aggregates(): object
    {
        $select = [
            'count(*) as total',
            'coalesce(sum(total_gross - total_vat), 0) as net',
            'coalesce(sum(total_vat), 0) as vat',
            "sum(case when status = 'draft' then 1 else 0 end) as drafts",
            "sum(case when status = 'sent' then 1 else 0 end) as sent",
        ];
        if ($this->hasPayments()) {
            $paymentEligibility = $this->type === 'self' ? ' and reversal_of_id is null' : '';
            $select[] = "sum(case when payment_status in ('unpaid', 'partial', 'overdue'){$paymentEligibility} then 1 else 0 end) as open";
            $select[] = "sum(case when payment_status = 'overdue'{$paymentEligibility} then 1 else 0 end) as overdue";
        }

        return $this->baseQuery()->selectRaw(implode(', ', $select))->firstOrFail();
    }

    private function statusValue(mixed $value): string
    {
        return $value instanceof BackedEnum ? (string) $value->value : (string) $value;
    }

    private function definitions(): array
    {
        return [
            'sales' => array_merge(['model' => SalesInvoice::class, 'base' => 'sell-invoices', 'payments' => true, 'tabs' => ['', 'draft', 'unpaid', 'overdue']], __('app.documents.index.types.sales')),
            'purchase' => array_merge(['model' => PurchaseInvoice::class, 'base' => 'purchase-invoices', 'create' => null, 'payments' => true, 'tabs' => ['', 'draft', 'unpaid', 'overdue']], __('app.documents.index.types.purchase')),
            'self' => array_merge(['model' => SelfInvoice::class, 'base' => 'self-invoices', 'payments' => true, 'tabs' => ['', 'draft', 'unpaid', 'overdue']], __('app.documents.index.types.self')),
            'proforma' => array_merge(['model' => ProformaInvoice::class, 'base' => 'proforma', 'payments' => false, 'tabs' => ['', 'draft', 'sent', 'converted']], __('app.documents.index.types.proforma')),
            'credit' => array_merge(['model' => CreditNote::class, 'base' => 'credit-notes', 'payments' => false, 'tabs' => ['', 'draft', 'xml_validated', 'sent']], __('app.documents.index.types.credit')),
        ];
    }
};
?>

<x-slot:header>
    <div>
        <p class="text-xs font-medium text-content-muted">{{ __('app.nav.documents') }}</p>
        <h1 class="text-lg font-semibold text-content">{{ $this->title() }}</h1>
    </div>
</x-slot:header>

@php
    $definition = $this->definition();
    $actionDocuments = $documents->getCollection()->map(fn ($document) => [
        'id' => $document->id,
        'number' => $document->number,
        'contactId' => $document->contact_id,
        'status' => $this->statusValue($document->status),
        'sdiEditable' => $document->isSdiEditable(),
        'paymentStatus' => $this->statusValue($document->payment_status),
        'dueDate' => $document->due_date?->format('Y-m-d'),
        'totalGross' => (int) $document->total_gross,
        'netDue' => (int) $document->net_due,
        'totalPaid' => (int) $document->total_paid,
        'payments' => $this->hasPayments() ? $document->payments->map(fn ($payment) => [
            'id' => $payment->id,
            'amount' => (int) $payment->amount,
            'paidAt' => $payment->paid_at?->format('Y-m-d'),
            'reference' => $payment->reference,
            'notes' => $payment->notes,
            'bankName' => $payment->bank_name,
        ])->values() : [],
    ])->values();
    $linkableInvoices = $type === 'proforma'
        ? SalesInvoice::query()
            ->whereNull('proforma_id')
            ->whereIn('contact_id', $documents->getCollection()->pluck('contact_id')->filter()->unique())
            ->orderByDesc('date')
            ->get(['id', 'number', 'contact_id', 'date', 'total_gross'])
            ->map(fn ($invoice) => ['id' => $invoice->id, 'number' => $invoice->number, 'contactId' => $invoice->contact_id, 'date' => $invoice->date->format('Y-m-d'), 'totalGross' => (int) $invoice->total_gross])
            ->values()
        : [];
    $actionConfig = [
        'type' => $type,
        'base' => '/'.$definition['base'],
        'documents' => $actionDocuments,
        'canEmail' => in_array($type, ['sales', 'credit', 'proforma'], true),
        'canPay' => $this->hasPayments(),
        'canXml' => in_array($type, ['sales', 'self', 'credit'], true),
        'linkableInvoices' => $linkableInvoices,
        'i18n' => array_merge(__('app.documents.action_center'), [
            'close' => __('app.common.close'),
            'cancel' => __('app.common.cancel'),
            'delete' => __('app.common.delete'),
            'recipient' => __('app.dashboard.reminder_recipient'),
            'cc' => __('app.dashboard.reminder_cc'),
            'bcc' => __('app.dashboard.reminder_bcc'),
            'subject' => __('app.dashboard.reminder_subject'),
            'email_loading_reminder' => __('app.dashboard.reminder_loading'),
            'sending' => __('app.dashboard.reminder_sending'),
            'confirm_and_send' => __('app.dashboard.reminder_send'),
            'operation_failed' => __('app.dashboard.reminder_failed'),
            'reminder_queued' => __('app.flash.reminder_queued'),
            'email_queued' => __('app.flash.email_queued'),
        ]),
    ];
    if ($this->hasPayments()) {
        $operationalStat = [
            'label' => __('app.documents.index.stat_open'),
            'value' => $open,
            'detail' => $overdue > 0 ? trans_choice('app.documents.index.detail_overdue', $overdue, ['count' => $overdue]) : __('app.documents.index.detail_none_overdue'),
            'detailClass' => $overdue > 0 ? 'text-danger' : 'text-content-muted',
        ];
    } else {
        $operationalStat = [
            'label' => __('app.documents.index.stat_drafts'),
            'value' => $drafts,
            'detail' => trans_choice('app.documents.index.detail_sent', $sent, ['count' => $sent]),
            'detailClass' => 'text-content-muted',
        ];
    }
    $monthNames = __('app.documents.index.months');
@endphp
<section
    class="space-y-5"
    x-data="documentActionCenter(@js($actionConfig))"
    x-on:document-action.window="handleAction($event.detail)"
>
    @php
        $hasFilters = $search !== '' || $status !== '' || $payment !== '' || ($type === 'sales' && $month !== null);
    @endphp

    <x-page-summary
        :eyebrow="__('app.documents.index.fiscal_year_eyebrow', ['year' => $fiscalYear])"
        :title="__('app.documents.index.summary_title', ['plural' => strtolower($definition['plural'])])"
        title-id="document-summary-title"
    >
        @if($definition['create'])
            <x-slot:actions>
                <x-button
                    :label="$definition['create']"
                    :link="'/' . $definition['base'] . '/create'"
                    size="cta"
                    class="shrink-0 active:translate-y-px"
                />
            </x-slot:actions>
        @endif

        <x-page-summary.stat :label="__('app.documents.index.stat_documents')" :value="$total" :detail="$definition['plural']" />
        <x-page-summary.stat :label="__('app.invoices.net_total')" :value="$this->money($net)" :detail="__('app.documents.index.stat_net_detail')" truncate />
        <x-page-summary.stat :label="__('app.invoices.vat_total')" :value="$this->money($vat)" :detail="__('app.documents.index.stat_vat_detail')" truncate />
        <x-page-summary.stat
            :label="$operationalStat['label']"
            :value="$operationalStat['value']"
            :detail="$operationalStat['detail']"
            :detail-class="$operationalStat['detailClass']"
        />
    </x-page-summary>

    @if($type === 'sales')
        <div class="space-y-3" aria-labelledby="sales-monthly-title">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="sales-monthly-title" class="text-sm font-semibold text-content">{{ __('app.documents.index.monthly_title', ['year' => $fiscalYear]) }}</h2>
                    <p class="mt-1 text-sm text-content-muted">{{ __('app.documents.index.monthly_subtitle') }}</p>
                </div>
                @if($month !== null)
                    <button
                        wire:click="selectMonth({{ $month }})"
                        type="button"
                        class="inline-flex h-9 shrink-0 items-center justify-center rounded-lg px-3 text-sm font-medium text-primary transition hover:bg-primary/5 focus:outline-none focus:ring-2 focus:ring-primary/20"
                    >
                        {{ __('app.documents.index.show_full_year') }}
                    </button>
                @endif
            </div>

            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6" role="group" aria-label="{{ __('app.documents.index.filter_by_month') }}">
                @foreach($monthlyBreakdown as $index => $monthStat)
                    @php
                        $isSelectedMonth = $month === $monthStat['month'];
                        $hasMonthDocuments = $monthStat['invoice_count'] > 0;
                    @endphp
                    <button
                        wire:click="selectMonth({{ $monthStat['month'] }})"
                        type="button"
                        @class([
                            'rounded-lg border px-3 py-2.5 text-left transition focus:outline-none focus:ring-2 focus:ring-primary/20',
                            'border-primary bg-primary/5' => $isSelectedMonth,
                            'border-border bg-white hover:border-border-strong' => ! $isSelectedMonth,
                        ])
                        aria-pressed="{{ $isSelectedMonth ? 'true' : 'false' }}"
                    >
                        <span @class(['block text-xs font-medium', 'text-primary' => $isSelectedMonth, 'text-content-muted' => ! $isSelectedMonth])>
                            {{ $monthNames[$monthStat['month']] }}
                        </span>
                        <span @class(['mt-1 block text-sm font-semibold tabular-nums', 'text-content' => $hasMonthDocuments, 'text-content-muted' => ! $hasMonthDocuments])>
                            {{ $this->money($monthStat['revenue_net']) }}
                        </span>
                        <span class="mt-0.5 block text-xs text-content-muted">
                            {{ trans_choice('app.documents.index.invoice_count', $monthStat['invoice_count'], ['count' => $monthStat['invoice_count']]) }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    @if($type === 'purchase')
        <p class="rounded-lg border border-info/20 bg-info-bg px-4 py-3 text-sm text-info">{{ __('app.documents.index.purchase_sdi_notice') }}</p>
    @endif

    <div class="border-b border-border">
        <div class="flex gap-1 overflow-x-auto" role="tablist" aria-label="{{ __('app.documents.index.filter_tabs_aria', ['plural' => strtolower($definition['plural'])]) }}">
            @foreach($definition['tabs'] as $tab)
                <button wire:click="selectTab('{{ $tab }}')" type="button" @class([
                    'inline-flex h-10 shrink-0 items-center border-b-2 px-3 text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-primary/20',
                    'border-primary text-primary' => $this->isActive($tab),
                    'border-transparent text-content-muted hover:border-border hover:text-content' => ! $this->isActive($tab),
                ]) aria-pressed="{{ $this->isActive($tab) ? 'true' : 'false' }}">
                    {{ $this->tabLabel($tab) }}
                </button>
            @endforeach
        </div>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="relative w-full sm:max-w-xl">
            <label for="document-search" class="sr-only">{{ __('app.documents.index.search_sr') }}</label>
            <x-icon name="o-magnifying-glass" class="pointer-events-none absolute left-3 top-1/2 size-5 -translate-y-1/2 text-content-muted" aria-hidden="true" />
            <input id="document-search" wire:model.live.debounce.350ms="search" type="search" class="block h-11 w-full rounded-lg border border-border-strong bg-white py-2 pl-10 pr-3 text-sm text-content placeholder:text-text-muted focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20" placeholder="{{ __('app.documents.index.search_placeholder', ['contact' => strtolower($definition['contact'])]) }}">
        </div>

        @if($hasFilters)
            <x-button :label="__('app.documents.index.clear_filters')" wire:click="resetFilters" variant="ghost" size="cta" />
        @endif
    </div>

    <x-loading-banner target="search,status,payment,month,sort,direction">{{ __('app.documents.index.loading') }}</x-loading-banner>

    <div class="hidden overflow-x-auto border-y border-border bg-white lg:block">
        <table class="min-w-full text-left text-sm">
            <thead class="border-b border-border bg-surface-muted text-content-muted">
                <tr>
                    @foreach (['number' => __('app.invoices.col_number'), 'date' => __('app.invoices.col_date')] as $column => $label)
                        @php
                            $isActiveSort = $sort === $column;
                            $ariaSort = $isActiveSort ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none';
                        @endphp
                        <th scope="col" aria-sort="{{ $ariaSort }}" class="px-5 py-3 text-xs font-medium">
                            <button wire:click="sortBy('{{ $column }}')" type="button" class="inline-flex min-h-6 items-center gap-1.5 rounded text-left transition hover:text-content focus:outline-none focus:ring-2 focus:ring-primary/20" aria-label="{{ __('app.documents.index.sort_by', ['label' => $label]) }}">
                                <span>{{ $label }}</span>
                                <x-icon :name="$isActiveSort ? ($direction === 'asc' ? 'o-chevron-up' : 'o-chevron-down') : 'o-chevron-up-down'" @class(['size-3.5', 'text-primary' => $isActiveSort, 'opacity-40' => ! $isActiveSort]) />
                            </button>
                        </th>
                    @endforeach
                    <th scope="col" class="px-5 py-3 text-xs font-medium">{{ $definition['contact'] }}</th>
                    @php
                        $isActiveSort = $sort === 'total_gross';
                        $ariaSort = $isActiveSort ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none';
                    @endphp
                    <th scope="col" aria-sort="{{ $ariaSort }}" class="px-5 py-3 text-right text-xs font-medium">
                        <button wire:click="sortBy('total_gross')" type="button" class="inline-flex min-h-6 items-center gap-1.5 rounded text-right transition hover:text-content focus:outline-none focus:ring-2 focus:ring-primary/20" aria-label="{{ __('app.documents.index.sort_by', ['label' => __('app.documents.index.sort_net')]) }}">
                            <span>{{ __('app.invoices.net_total') }}</span>
                            <x-icon :name="$isActiveSort ? ($direction === 'asc' ? 'o-chevron-up' : 'o-chevron-down') : 'o-chevron-up-down'" @class(['size-3.5', 'text-primary' => $isActiveSort, 'opacity-40' => ! $isActiveSort]) />
                        </button>
                    </th>
                    <th scope="col" class="px-5 py-3 text-right text-xs font-medium">{{ __('app.invoices.vat_total') }}</th>
                    <th scope="col" class="px-5 py-3 text-right text-xs font-medium">{{ __('app.invoices.col_total') }}</th>
                    @php
                        $isActiveSort = $sort === 'due_date';
                        $ariaSort = $isActiveSort ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none';
                    @endphp
                    <th scope="col" aria-sort="{{ $ariaSort }}" class="px-5 py-3 text-xs font-medium">
                        <button wire:click="sortBy('due_date')" type="button" class="inline-flex min-h-6 items-center gap-1.5 rounded text-left transition hover:text-content focus:outline-none focus:ring-2 focus:ring-primary/20" aria-label="{{ __('app.documents.index.sort_by', ['label' => __('app.documents.index.sort_due_date')]) }}">
                            <span>{{ __('app.invoices.due_date') }}</span>
                            <x-icon :name="$isActiveSort ? ($direction === 'asc' ? 'o-chevron-up' : 'o-chevron-down') : 'o-chevron-up-down'" @class(['size-3.5', 'text-primary' => $isActiveSort, 'opacity-40' => ! $isActiveSort]) />
                        </button>
                    </th>
                    <th scope="col" class="px-5 py-3 text-xs font-medium">{{ __('app.invoices.col_status') }}</th>
                    @if($this->hasPayments())
                        <th scope="col" class="px-5 py-3 text-xs font-medium">{{ __('app.documents.index.col_payment') }}</th>
                    @endif
                    <th scope="col" class="w-14 px-3 py-3 text-right text-xs font-medium"><span class="sr-only">{{ __('app.documents.index.actions_sr') }}</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse($documents as $document)
                    <tr class="transition-colors hover:bg-surface-muted/70 focus-within:bg-primary-subtle">
                        <td class="px-5 py-4 align-top">
                            <x-app-link href="/{{ $definition['base'] }}/{{ $document->id }}/edit" class="rounded font-medium text-content transition hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                {{ $document->number ?? __('app.documents.index.document_fallback', ['id' => $document->id]) }}
                            </x-app-link>
                            @if($type === 'self' && $document->reversalOf)
                                <p class="mt-1 text-xs text-content-muted">{{ __('app.documents.index.reversal_of', ['number' => $document->reversalOf->number]) }}</p>
                            @elseif($type === 'self' && $document->reversal)
                                <p class="mt-1 text-xs text-content-muted">{{ __('app.documents.index.reversed_by', ['number' => $document->reversal->number]) }}</p>
                            @else
                                <p class="mt-1 text-xs text-content-muted">{{ __('app.documents.index.document_label') }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4 align-top text-content-muted">{{ \Carbon\Carbon::parse($document->date)->format('d/m/Y') }}</td>
                        <td class="px-5 py-4 align-top text-content">{{ $document->contact?->name ?? __('app.documents.index.unassigned') }}</td>
                        <td class="px-5 py-4 align-top text-right tabular-nums">
                            <p class="font-medium text-content">{{ $this->money($document->total_gross - $document->total_vat) }}</p>
                        </td>
                        <td class="px-5 py-4 align-top text-right font-medium tabular-nums text-content">{{ $this->money($document->total_vat) }}</td>
                        <td class="px-5 py-4 align-top text-right tabular-nums">
                            <p class="font-semibold text-content">{{ $this->money($document->total_gross) }}</p>
                            @if($this->showsPaymentStatus($document) && (int) $document->net_due !== (int) $document->total_gross)
                                <p class="mt-1 text-xs text-content-muted">{{ __('app.documents.index.remaining', ['amount' => $this->money($document->net_due)]) }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4 align-top whitespace-nowrap text-content-muted">
                            {{ $document->due_date?->format('d/m/Y') ?? __('app.documents.index.no_due_date') }}
                        </td>
                        <td class="px-5 py-4 align-top whitespace-nowrap">
                            @if($this->supportsSdiSubmissionState())
                                <x-documents.sdi-submission-status :submission="$document->activeSdiSubmission" :fallback-label="$this->statusLabel($document->status)" :fallback-variant="$this->statusTone($document->status)" />
                            @else
                                <x-badge :value="$this->statusLabel($document->status)" :variant="$this->statusTone($document->status)" />
                            @endif
                        </td>
                        @if($this->hasPayments())
                            <td class="px-5 py-4 align-top whitespace-nowrap">
                                @if($this->showsPaymentStatus($document))
                                    <x-badge :value="$this->statusLabel($document->payment_status)" :variant="$this->statusTone($document->payment_status)" />
                                @endif
                            </td>
                        @endif
                        <td class="px-3 py-4 align-top text-right"><x-documents.document-actions :document="$document" :type="$type" :base="$definition['base']" /></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $this->hasPayments() ? 10 : 9 }}">
                            <x-empty-state
                                :title="$hasFilters ? __('app.documents.index.empty_filtered') : __('app.documents.index.empty_none', ['singular' => $definition['singular']])"
                            >
                                @if($hasFilters)
                                    <button wire:click="resetFilters" type="button" class="mt-3 text-sm font-medium text-primary underline underline-offset-4 focus:outline-none focus:ring-2 focus:ring-primary/20">{{ __('app.documents.index.clear_filters') }}</button>
                                @elseif($definition['create'])
                                    <x-app-link href="/{{ $definition['base'] }}/create" class="mt-3 inline-flex text-sm font-medium text-primary underline underline-offset-4 focus:outline-none focus:ring-2 focus:ring-primary/20">{{ $definition['create'] }}</x-app-link>
                                @endif
                            </x-empty-state>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="divide-y divide-border border-y border-border bg-white lg:hidden">
        @forelse($documents as $document)
            <article class="p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <x-app-link href="/{{ $definition['base'] }}/{{ $document->id }}/edit" class="block truncate rounded text-sm font-semibold text-content transition hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                            {{ $document->number ?? __('app.documents.index.document_fallback', ['id' => $document->id]) }}
                        </x-app-link>
                        <p class="mt-1 truncate text-sm text-content-muted">{{ $document->contact?->name ?? __('app.documents.index.unassigned') }}</p>
                        @if($type === 'self' && $document->reversalOf)
                            <p class="mt-1 text-xs text-content-muted">{{ __('app.documents.index.reversal_of', ['number' => $document->reversalOf->number]) }}</p>
                        @elseif($type === 'self' && $document->reversal)
                            <p class="mt-1 text-xs text-content-muted">{{ __('app.documents.index.reversed_by', ['number' => $document->reversal->number]) }}</p>
                        @endif
                    </div>
                    <div class="flex shrink-0 items-start gap-1">
                        @if($this->supportsSdiSubmissionState())
                            <x-documents.sdi-submission-status :submission="$document->activeSdiSubmission" :fallback-label="$this->statusLabel($document->status)" :fallback-variant="$this->statusTone($document->status)" />
                        @else
                            <x-badge :value="$this->statusLabel($document->status)" :variant="$this->statusTone($document->status)" />
                        @endif
                        <x-documents.document-actions :document="$document" :type="$type" :base="$definition['base']" />
                    </div>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                    <div>
                        <p class="text-xs text-content-muted">{{ __('app.invoices.col_date') }}</p>
                        <p class="mt-1 text-content">{{ \Carbon\Carbon::parse($document->date)->format('d/m/Y') }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs text-content-muted">{{ __('app.invoices.col_total') }}</p>
                        <p class="mt-1 font-semibold tabular-nums text-content">{{ $this->money($document->total_gross) }}</p>
                        @if($this->showsPaymentStatus($document) && (int) $document->net_due !== (int) $document->total_gross)
                            <p class="mt-1 text-xs tabular-nums text-content-muted">{{ __('app.documents.index.remaining', ['amount' => $this->money($document->net_due)]) }}</p>
                        @endif
                    </div>
                    <div>
                        <p class="text-xs text-content-muted">{{ __('app.invoices.due_date') }}</p>
                        <p class="mt-1 text-content">{{ $document->due_date?->format('d/m/Y') ?? __('app.documents.index.no_due_date') }}</p>
                    </div>
                    @if($this->showsPaymentStatus($document))
                        <div class="text-right">
                            <p class="text-xs text-content-muted">{{ __('app.documents.index.col_payment') }}</p>
                            <div class="mt-1 inline-flex"><x-badge :value="$this->statusLabel($document->payment_status)" :variant="$this->statusTone($document->payment_status)" /></div>
                        </div>
                    @else
                        <div class="text-right">
                            <p class="text-xs text-content-muted">{{ __('app.invoices.net_total') }}</p>
                            <p class="mt-1 tabular-nums text-content">{{ $this->money($document->total_gross - $document->total_vat) }}</p>
                        </div>
                    @endif
                </div>
            </article>
        @empty
            <x-empty-state
                :title="$hasFilters ? __('app.documents.index.empty_filtered') : __('app.documents.index.empty_none', ['singular' => $definition['singular']])"
            >
                @if($hasFilters)
                    <button wire:click="resetFilters" type="button" class="mt-3 text-sm font-medium text-primary underline underline-offset-4 focus:outline-none focus:ring-2 focus:ring-primary/20">{{ __('app.documents.index.clear_filters') }}</button>
                @elseif($definition['create'])
                    <x-app-link href="/{{ $definition['base'] }}/create" class="mt-3 inline-flex text-sm font-medium text-primary underline underline-offset-4 focus:outline-none focus:ring-2 focus:ring-primary/20">{{ $definition['create'] }}</x-app-link>
                @endif
            </x-empty-state>
        @endforelse
    </div>

    @if($documents->hasPages())
        <div class="pt-1">{{ $documents->links() }}</div>
    @endif
    <x-documents.document-action-center />
</section>
