<?php

use App\Contracts\SdiProvider;
use App\Enums\InvoiceStatus;
use App\Models\Contact;
use App\Models\FiscalDocument;
use App\Models\ProformaInvoice;
use App\Services\PostHogTelemetryService;
use App\Services\ReportService;
use App\Settings\CompanySettings;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::app')] class extends Component {
    public int $fiscalYear;

    public bool $isCurrentYear;

    public bool $hasVatAccounting;

    public bool $selfInvoicesEnabled;

    public array $stats = [];

    public function mount(CompanySettings $companySettings): void
    {
        $this->fiscalYear = (int) session('fiscal_year', now()->year);
        $this->isCurrentYear = $this->fiscalYear === now()->year;
        $this->hasVatAccounting = $companySettings->company_fiscal_regime !== 'RF19';
        $this->selfInvoicesEnabled = $this->hasVatAccounting || $companySettings->rf19_self_invoices_enabled;
        $this->loadStats();
        app(PostHogTelemetryService::class)->capture('dashboard_viewed', ['fiscal_year' => $this->fiscalYear], request()->user());
    }

    public function title(): string
    {
        return __('app.dashboard.page_title');
    }

    public function loadStats(): void
    {
        $stats = app(ReportService::class)->getDashboardStats($this->fiscalYear);
        $stats['hasInvoices'] = FiscalDocument::whereYear('date', $this->fiscalYear)->exists();
        $stats['hasSdi'] = app(SdiProvider::class)->isActivated();
        $stats['hasContacts'] = Contact::exists();
        $stats['recentInvoices'] = $stats['recentInvoices']->map(fn ($invoice) => [
            'id' => $invoice->id,
            'number' => $invoice->number,
            'contact' => $invoice->contact?->name,
            'date' => $this->formatDate($invoice->date),
            'total_net' => (int) $invoice->total_gross - (int) $invoice->total_vat,
            'total_vat' => (int) $invoice->total_vat,
            'payment_status' => $invoice->paymentStatusValue(),
        ])->all();
        $stats['upcomingDueDates'] = $stats['upcomingDueDates']->map(function ($invoice) {
            $dueDate = $invoice->due_date === null ? null : Carbon::parse($invoice->due_date)->startOfDay();
            $daysUntilDue = $dueDate === null ? null : now()->startOfDay()->diffInDays($dueDate, false);
            [$dueTone, $dueLabel, $dueDetail, $isUrgent] = match (true) {
                $daysUntilDue === null => ['default', __('app.dashboard.due_label_verify'), __('app.dashboard.due_detail_none'), false],
                $daysUntilDue < 0 => ['danger', __('app.dashboard.due_label_overdue'), trans_choice('app.dashboard.due_detail_overdue', abs($daysUntilDue), ['count' => abs($daysUntilDue)]), true],
                $daysUntilDue === 0 => ['danger', __('app.dashboard.due_label_today'), __('app.dashboard.due_detail_today'), true],
                $daysUntilDue <= 7 => ['warning', __('app.dashboard.due_label_urgent'), trans_choice('app.dashboard.due_detail_in', $daysUntilDue, ['count' => $daysUntilDue]), true],
                $daysUntilDue <= 30 => ['info', __('app.dashboard.due_label_soon'), trans_choice('app.dashboard.due_detail_in', $daysUntilDue, ['count' => $daysUntilDue]), false],
                default => ['default', __('app.dashboard.due_label_future'), trans_choice('app.dashboard.due_detail_in', $daysUntilDue, ['count' => $daysUntilDue]), false],
            };

            return [
                'id' => $invoice->id,
                'number' => $invoice->number,
                'contact' => $invoice->contact?->name,
                'email' => $invoice->contact?->email,
                'due_date' => $this->formatDate($invoice->due_date),
                'remaining_balance' => $invoice->remainingBalance(),
                'days_until_due' => $daysUntilDue,
                'due_tone' => $dueTone,
                'due_label' => $dueLabel,
                'due_detail' => $dueDetail,
                'is_urgent' => $isUrgent,
                'reminder_scenario' => $daysUntilDue < 0 ? 'overdue' : 'upcoming',
                'reminder_label' => $daysUntilDue < 0 ? __('app.dashboard.reminder_overdue') : __('app.dashboard.reminder_upcoming'),
                'payment_reminder_count' => (int) ($invoice->payment_reminder_count ?? 0),
                'last_payment_reminder_at' => $this->formatDate($invoice->last_payment_reminder_at),
            ];
        }
        )->all();
        $stats['proformaIssuanceDeadlines'] = app(ReportService::class)
            ->paidProformasAwaitingIssuedInvoice()
            ->map(fn (ProformaInvoice $proforma) => $this->proformaIssuanceDeadline($proforma, $this->isCurrentYear))
            ->sortBy([
                ['sort_order', 'asc'],
                ['due_date_sort', 'asc'],
                ['id', 'asc'],
            ])
            ->values()
            ->all();
        $stats['f24Upcoming'] = collect($stats['f24Upcoming'] ?? [])
            ->map(function ($payment) {
                $dueDate = $payment->due_date === null ? null : $payment->due_date->copy()->startOfDay();
                $daysUntilDue = $dueDate === null ? null : now()->startOfDay()->diffInDays($dueDate, false);
                [$dueTone, $dueLabel, $dueDetail, $isUrgent] = match (true) {
                    $daysUntilDue === null => ['warning', __('app.f24.status_planned'), __('app.f24.attention_no_due'), false],
                    $daysUntilDue < 0 => ['danger', __('app.f24.status_overdue'), trans_choice('app.f24.attention_overdue_by', abs($daysUntilDue), ['count' => abs($daysUntilDue)]), true],
                    $daysUntilDue === 0 => ['danger', __('app.f24.attention_due_today'), __('app.f24.attention_due_today_detail'), true],
                    $daysUntilDue <= 7 => ['warning', __('app.f24.attention_urgent'), trans_choice('app.f24.attention_due_in', $daysUntilDue, ['count' => $daysUntilDue]), true],
                    default => ['info', __('app.f24.attention_soon'), trans_choice('app.f24.attention_due_in', $daysUntilDue, ['count' => $daysUntilDue]), false],
                };

                return [
                    'id' => $payment->id,
                    'label' => $payment->primaryLabel(),
                    'due_date' => $this->formatDate($payment->due_date),
                    'amount_cents' => (int) $payment->balance_cents,
                    'is_overdue' => $payment->isOverdue(),
                    'days_until_due' => $daysUntilDue,
                    'due_tone' => $dueTone,
                    'due_label' => $dueLabel,
                    'due_detail' => $dueDetail,
                    'is_urgent' => $isUrgent,
                    'href' => route('f24.edit', $payment),
                ];
            }
            )
            ->sortBy([
                    ['is_urgent', 'desc'],
                    ['days_until_due', 'asc'],
                    ['id', 'asc'],
                ])
            ->values()
            ->all();
        $this->stats = $stats;
    }

    public function currency(int|float|null $cents): string
    {
        return '€ '.number_format(((int) $cents) / 100, 2, ',', '.');
    }

    private function formatDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return ($value instanceof CarbonInterface ? $value : Carbon::parse($value))->format('d/m/Y');
    }

    private function proformaIssuanceDeadline(ProformaInvoice $proforma, bool $canCreateInvoice): array
    {
        $totalPaid = 0;
        $settlementPayment = $proforma->payments
            ->sortBy(fn ($payment) => [
                $payment->paid_at?->format('Y-m-d') ?? '9999-12-31',
                $payment->id,
            ])
            ->first(function ($payment) use (&$totalPaid, $proforma) {
                $totalPaid += (int) $payment->amount;

                return $totalPaid >= $proforma->net_due;
            }
            );
        $settlementDate = $settlementPayment?->paid_at?->startOfDay();
        $dueDate = $settlementDate?->copy()->addDays(12);
        $daysUntilDue = $dueDate === null ? null : now()->startOfDay()->diffInDays($dueDate, false);
        $linkedInvoice = $proforma->convertedInvoice;
        $hasLinkedDraft = $linkedInvoice !== null && in_array($linkedInvoice->status, [
            InvoiceStatus::Draft,
            InvoiceStatus::Generated,
            InvoiceStatus::XmlValidated,
        ], true);
        [$tone, $deadlineLabel, $deadlineDetail, $sortOrder] = match (true) {
            $daysUntilDue === null => ['warning', __('app.dashboard.proforma_settlement_verify'), __('app.dashboard.proforma_settlement_hint'), 2],
            $daysUntilDue < 0 => ['danger', __('app.dashboard.due_label_overdue'), trans_choice('app.dashboard.proforma_overdue_detail', abs($daysUntilDue), ['count' => abs($daysUntilDue)]), 0],
            $daysUntilDue === 0 => ['danger', __('app.dashboard.due_label_today'), __('app.dashboard.proforma_due_today_detail'), 0],
            default => ['warning', trans_choice('app.dashboard.proforma_due_in', $daysUntilDue, ['count' => $daysUntilDue]), __('app.dashboard.proforma_due_detail'), 1],
        };

        return [
            'id' => $proforma->id,
            'type' => 'proforma_issuance',
            'title' => $proforma->contact?->name ?: __('app.dashboard.proforma_client_fallback'),
            'detail' => __('app.dashboard.proforma_detail', [
                'number' => $proforma->number ?: __('app.dashboard.proforma_no_ref'),
                'settlement' => $this->formatDate($settlementDate) ?? __('app.dashboard.settlement_unverified'),
            ]),
            'value' => $deadlineLabel,
            'meta' => $dueDate === null ? $deadlineDetail : __('app.dashboard.proforma_meta', [
                'date' => $this->formatDate($dueDate),
                'detail' => $deadlineDetail,
            ]),
            'href' => $hasLinkedDraft ? route('sell-invoices.edit', $linkedInvoice) : route('proforma.edit', $proforma),
            'tone' => $tone,
            'action' => $hasLinkedDraft ? __('app.dashboard.action_open_invoice') : ($canCreateInvoice ? __('app.dashboard.action_create_invoice') : __('app.dashboard.action_open_proforma')),
            'convert_action' => ! $hasLinkedDraft && $canCreateInvoice ? route('proforma.convert', $proforma) : null,
            'sort_order' => $sortOrder,
            'due_date_sort' => $dueDate?->toDateString() ?? '9999-12-31',
        ];
    }
};
?>

<x-slot:header>
    <div>
        <p class="text-xs font-medium text-content-muted">{{ __('app.dashboard.page_eyebrow') }}</p>
        <h1 class="text-lg font-semibold text-content">{{ __('app.dashboard.page_title') }}</h1>
    </div>
</x-slot:header>

@php
    $periodLabel = $isCurrentYear ? __('app.dashboard.period_ytd') : __('app.dashboard.period_year', ['year' => $fiscalYear]);
    $overdueCount = $stats['paymentSummary']['overdue']['count'] ?? 0;
    $overdueNet = $stats['paymentSummary']['overdue']['outstanding_net'] ?? 0;
    $partialCount = $stats['paymentSummary']['partial']['count'] ?? 0;
    $summaryItems = [
        ['label' => __('app.dashboard.kpi_revenue'), 'value' => $this->currency($stats['revenueYtd']), 'detail' => trans_choice('app.dashboard.invoices_issued_count', $stats['invoicesYtd'], ['count' => $stats['invoicesYtd']]), 'period' => __('app.dashboard.period_ex_vat', ['period' => $periodLabel]), 'href' => '/sell-invoices'],
        ['label' => __('app.dashboard.kpi_outstanding'), 'value' => $this->currency($stats['outstandingNetYtd']), 'detail' => trans_choice('app.dashboard.open_documents_count', $stats['openInvoicesCount'], ['count' => $stats['openInvoicesCount']]), 'period' => __('app.dashboard.period_net_remaining', ['period' => $periodLabel]), 'href' => '/sell-invoices?payment=open'],
        ['label' => __('app.dashboard.kpi_overdue'), 'value' => $this->currency($overdueNet), 'detail' => trans_choice('app.dashboard.docs_to_chase_count', $overdueCount, ['count' => $overdueCount]), 'period' => __('app.dashboard.period_net_remaining', ['period' => $periodLabel]), 'href' => '/sell-invoices?payment=overdue', 'tone' => $overdueCount > 0 ? 'danger' : 'default'],
    ];
    $attentionItems = [];
    $attentionAction = $isCurrentYear ? __('app.dashboard.action_open') : __('app.dashboard.action_consult');
    $reminderCount = count($stats['upcomingDueDates']);
    if ($reminderCount > 0) {
        $attentionItems[] = ['title' => __('app.dashboard.reminders_title'), 'detail' => trans_choice('app.dashboard.reminders_detail', $reminderCount, ['count' => $reminderCount]), 'value' => null, 'href' => '#payment-reminders', 'tone' => $overdueCount > 0 ? 'danger' : 'warning', 'action' => __('app.dashboard.reminders_action')];
    }
    if ($stats['readyForSdiCount'] > 0) {
        $attentionItems[] = $stats['hasSdi']
            ? ['title' => __('app.dashboard.ready_sdi_title'), 'detail' => trans_choice('app.dashboard.ready_sdi_detail', $stats['readyForSdiCount'], ['count' => $stats['readyForSdiCount']]), 'value' => null, 'href' => '/sell-invoices?status=xml_validated', 'tone' => 'info', 'action' => __('app.dashboard.ready_sdi_action', ['action' => $attentionAction])]
            : ['title' => __('app.dashboard.configure_sdi_title'), 'detail' => trans_choice('app.dashboard.configure_sdi_detail', $stats['readyForSdiCount'], ['count' => $stats['readyForSdiCount']]), 'value' => null, 'href' => route('settings.openapi'), 'tone' => 'warning', 'action' => $isCurrentYear ? __('app.dashboard.configure_sdi') : __('app.dashboard.action_consult')];
    }
    if ($partialCount > 0) {
        $attentionItems[] = ['title' => __('app.dashboard.partial_collections_title'), 'detail' => trans_choice('app.dashboard.partial_collections_detail', $partialCount, ['count' => $partialCount]), 'value' => null, 'href' => '/sell-invoices?payment=partial', 'tone' => 'warning', 'action' => __('app.dashboard.partial_collections_action', ['action' => $attentionAction])];
    }
    $f24AttentionItems = collect($stats['f24Upcoming'] ?? [])
        ->map(function (array $payment) {
            $dueDateLabel = $payment['due_date'] ?? __('app.f24.status_planned');

            return [
                'type' => 'f24_deadline',
                'title' => $payment['label'],
                'detail' => __('app.f24.attention_detail', ['date' => $dueDateLabel]),
                'meta' => $payment['due_detail'],
                'value' => $payment['due_label'],
                'amount' => $this->currency($payment['amount_cents']),
                'href' => $payment['href'],
                'tone' => $payment['due_tone'],
                'is_urgent' => $payment['is_urgent'],
                'action' => __('app.f24.attention_action'),
            ];
        })
        ->all();
    $attentionItems = [
        ...$stats['proformaIssuanceDeadlines'],
        ...$f24AttentionItems,
        ...$attentionItems,
    ];
    $firstDueDate = null;
    $attentionUrgencyCount = count($attentionItems);
@endphp

<section class="dashboard-page space-y-7 lg:space-y-8">
    <div class="dashboard-heading flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-content sm:text-3xl">{{ __('app.dashboard.heading') }}</h2>
            <p class="mt-2 text-sm text-content-muted">{{ __('app.dashboard.fiscal_year_line', ['year' => $fiscalYear]) }} · {{ $isCurrentYear ? __('app.dashboard.heading_subtitle_current') : __('app.dashboard.heading_subtitle_past', ['year' => $fiscalYear]) }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs text-content-muted" role="status" aria-live="polite"><span wire:loading.remove wire:target="loadStats">{{ __('app.dashboard.updated_now') }}</span><span wire:loading wire:target="loadStats">{{ __('app.dashboard.updating') }}</span></span>
            <x-button :label="__('app.dashboard.refresh')" wire:click="loadStats" variant="secondary" size="cta" spinner="loadStats" />
            @if($isCurrentYear)
                <x-button :label="__('app.dashboard.new_invoice')" :link="route('sell-invoices.create')" size="cta" />
            @endif
        </div>
    </div>

    @unless($isCurrentYear)
        <x-alert variant="warning">{{ __('app.dashboard.readonly_banner', ['year' => $fiscalYear]) }}</x-alert>
    @endunless

    @if(! $stats['hasInvoices'] && ! $stats['hasContacts'])
        <x-alert variant="info" :title="__('app.dashboard.empty_title')">
            <p>{{ __('app.dashboard.empty_body') }}</p>
            @if($isCurrentYear)
                <div class="mt-4 flex flex-wrap gap-2">
                    <x-button :label="__('app.dashboard.new_contact')" :link="route('contacts.create')" variant="secondary" size="md" />
                    <x-button :label="__('app.dashboard.new_invoice')" :link="route('sell-invoices.create')" size="md" />
                </div>
            @endif
        </x-alert>
    @endif

    <x-dashboard.summary :items="$summaryItems" />

    <div class="grid gap-6 xl:grid-cols-12">
        <div class="xl:col-span-7"><x-dashboard.attention-queue :items="$attentionItems" :first-due-date="$firstDueDate" :urgency-count="$attentionUrgencyCount" /></div>
        <div class="xl:col-span-5 space-y-6">
            <x-dashboard.upcoming-due-dates :invoices="$stats['upcomingDueDates']" />
            <x-dashboard.f24-summary
                :paid-ytd="$stats['f24PaidYtd'] ?? 0"
                :planned-total="$stats['f24PlannedTotal'] ?? 0"
                :overdue-total="$stats['f24OverdueTotal'] ?? 0"
                :upcoming="$stats['f24Upcoming'] ?? []"
            />
        </div>
    </div>

    <x-dashboard.recent-document-list :invoices="$stats['recentInvoices']" />

    @if($hasVatAccounting)
        @php
            $f24IvaPaid = (int) ($stats['f24IvaPaidYtd'] ?? 0);
            $f24IvaPlanned = (int) ($stats['f24IvaPlannedYtd'] ?? 0);
            $f24IvaTotal = $f24IvaPaid + $f24IvaPlanned;
            $vatCheck = (int) $stats['vatBalanceYtd'] - $f24IvaPaid;
        @endphp
        <section class="dashboard-vat-summary grid gap-4 p-4 sm:grid-cols-3 sm:items-end" aria-labelledby="vat-summary-title">
            <div>
                <h2 id="vat-summary-title" class="text-sm font-semibold text-content">{{ __('app.dashboard.vat_balance_period', ['period' => $periodLabel]) }}</h2>
                <p class="mt-1 text-sm text-content-muted">
                    <span class="font-semibold tabular-nums text-content">{{ $this->currency(abs($stats['vatBalanceYtd'])) }}</span>
                    {{ $stats['vatBalanceYtd'] >= 0 ? __('app.dashboard.vat_balance_owed') : __('app.dashboard.vat_balance_credit') }}
                </p>
                <p class="mt-1 text-xs text-content-muted">{{ __('app.f24.vat_check_from_docs') }}</p>
            </div>
            <div>
                <p class="text-sm font-semibold text-content">{{ __('app.f24.iva_summary') }}</p>
                <p class="mt-1 text-sm text-content-muted">
                    <span class="font-semibold tabular-nums text-content">{{ $this->currency($f24IvaTotal) }}</span>
                </p>
                <p class="mt-1 text-xs text-content-muted">
                    {{ __('app.f24.iva_paid') }}:
                    <span class="font-semibold tabular-nums text-content-secondary">{{ $this->currency($f24IvaPaid) }}</span>
                    · {{ __('app.f24.iva_planned') }}:
                    <span class="font-semibold tabular-nums text-content-secondary">{{ $this->currency($f24IvaPlanned) }}</span>
                </p>
            </div>
            <div class="sm:text-right">
                <p class="text-sm font-semibold text-content">{{ __('app.f24.vat_check_title') }}</p>
                <p class="mt-1 text-sm text-content-muted">
                    <span class="font-semibold tabular-nums text-content">{{ $this->currency(abs($vatCheck)) }}</span>
                    {{ $vatCheck >= 0 ? __('app.f24.vat_check_still_due') : __('app.f24.vat_check_overpaid') }}
                </p>
                <p class="mt-1 text-xs text-content-muted">
                    {{ __('app.dashboard.vat_collected_separate') }}
                    <span class="font-semibold tabular-nums text-content-secondary">{{ $this->currency($stats['collectedVatYtd']) }}</span>
                </p>
            </div>
            <p class="sm:col-span-3 text-xs leading-5 text-content-muted">{{ __('app.f24.vat_check_hint') }}</p>
        </section>
    @endif

    <x-dashboard.revenue-chart :revenue-trend="$stats['revenueTrend']" :revenue-projection="$stats['revenueProjection']" :revenue-ytd="$stats['revenueYtd']" :fiscal-year="$fiscalYear" />
</section>
