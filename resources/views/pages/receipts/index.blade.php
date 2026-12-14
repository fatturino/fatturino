<?php

use App\Enums\DailyReceiptStatus;
use App\Enums\FiscalRegime;
use App\Models\DailyReceipt;
use App\Settings\CompanySettings;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::app')] class extends Component {
    use WithPagination;

    public int $fiscalYear;

    #[Url(as: 'status', except: '')]
    public string $status = '';

    #[Url(as: 'from', except: '')]
    public string $dateFrom = '';

    #[Url(as: 'to', except: '')]
    public string $dateTo = '';

    public function mount(): void
    {
        $this->fiscalYear = (int) session('fiscal_year', now()->year);

        if ($this->dateFrom === '') {
            $this->dateFrom = now()->startOfMonth()->toDateString();
        }

        if ($this->dateTo === '') {
            $this->dateTo = now()->toDateString();
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'dateFrom', 'dateTo'], true)) {
            $this->resetPage();
        }
    }

    public function delete(int $id): void
    {
        DailyReceipt::query()->findOrFail($id)->delete();
        session()->flash('success', __('app.receipts.deleted'));
        $this->resetPage();
    }

    public function confirm(int $id): void
    {
        $receipt = DailyReceipt::query()->findOrFail($id);
        if ($receipt->status === DailyReceiptStatus::Confirmed) {
            return;
        }

        $receipt->forceFill(['status' => DailyReceiptStatus::Confirmed])->save();
        session()->flash('success', __('app.receipts.confirmed'));
    }

    public function resetFilters(): void
    {
        $this->reset('status');
        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo = now()->toDateString();
        $this->resetPage();
    }

    public function currency(int $cents): string
    {
        return '€ '.number_format($cents / 100, 2, ',', '.');
    }

    public function exportUrl(): string
    {
        return route('receipts.export', array_filter([
            'from' => $this->dateFrom,
            'to' => $this->dateTo,
            'status' => $this->status !== '' ? $this->status : null,
        ], fn ($value) => $value !== null && $value !== ''));
    }

    public function render()
    {
        $regime = FiscalRegime::tryFrom(app(CompanySettings::class)->company_fiscal_regime)
            ?? FiscalRegime::RF01;

        $receipts = $this->query()
            ->orderByDesc('date')
            ->orderByDesc('progressive_number')
            ->orderByDesc('id')
            ->paginate(15);

        $periodTotal = (int) $this->query()->sum('gross_cents');

        return view('pages::receipts.index', [
            'receipts' => $receipts,
            'periodTotal' => $periodTotal,
            'statuses' => DailyReceiptStatus::cases(),
            'currentRegime' => $regime,
        ]);
    }

    private function query(): Builder
    {
        return DailyReceipt::query()
            ->whereYear('date', $this->fiscalYear)
            ->when($this->dateFrom !== '', fn (Builder $query) => $query->whereDate('date', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn (Builder $query) => $query->whereDate('date', '<=', $this->dateTo))
            ->when($this->status !== '', fn (Builder $query) => $query->where('status', $this->status));
    }
};
?>

<x-slot:header>
    <div>
        <p class="text-xs font-medium text-content-muted">{{ __('app.nav.tax') }}</p>
        <h1 class="text-lg font-semibold text-content">{{ __('app.receipts.title') }}</h1>
    </div>
</x-slot:header>

@php
    $fieldClass = 'input-field mt-1.5 block w-full';
    $hasFilters = $status !== ''
        || $dateFrom !== now()->startOfMonth()->toDateString()
        || $dateTo !== now()->toDateString();
    $statusFilterOptions = ['' => __('app.common.all')];
    foreach ($statuses as $statusOption) {
        $statusFilterOptions[$statusOption->value] = $statusOption->label();
    }
@endphp

<section class="space-y-8">
    <x-page-summary
        :eyebrow="__('app.receipts.summary')"
        :title="__('app.receipts.summary_for_year', ['year' => $fiscalYear])"
        title-id="receipts-summary-title"
        metrics-class="grid grid-cols-1 gap-px bg-border sm:grid-cols-2"
    >
        <x-slot:actions>
            <x-button :label="__('app.receipts.new')" :link="route('receipts.create')" size="cta" class="shrink-0" />
        </x-slot:actions>

        <x-page-summary.stat :label="__('app.receipts.period_total')" :value="$this->currency($periodTotal)" />
        <x-page-summary.stat
            :label="__('app.receipts.current_regime')"
            :value="$currentRegime->label()"
        />
    </x-page-summary>

    <x-alert variant="info" :title="__('app.receipts.disclaimer_lead')">
        {{ __('app.receipts.disclaimer_body') }}
    </x-alert>

    <div class="space-y-5">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
            <div class="grid w-full flex-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label class="block text-sm font-medium text-content">
                    {{ __('app.receipts.filter_from') }}
                    <input type="date" wire:model.live="dateFrom" class="{{ $fieldClass }}">
                </label>
                <label class="block text-sm font-medium text-content">
                    {{ __('app.receipts.filter_to') }}
                    <input type="date" wire:model.live="dateTo" class="{{ $fieldClass }}">
                </label>
                <x-select
                    :label="__('app.receipts.filter_status')"
                    wire:model.live="status"
                    :options="$statusFilterOptions"
                />
                <div class="flex flex-wrap items-end gap-2">
                    <x-button
                        :label="__('app.receipts.export_csv')"
                        :link="$this->exportUrl()"
                        download
                        variant="secondary"
                        size="cta"
                        class="w-full sm:w-auto"
                    />
                    @if($hasFilters)
                        <x-button :label="__('app.common.reset')" wire:click="resetFilters" variant="ghost" size="cta" />
                    @endif
                </div>
            </div>
        </div>

        <p class="text-xs text-content-muted">{{ __('app.receipts.export_help') }}</p>

        <x-loading-banner target="status,dateFrom,dateTo">{{ __('app.receipts.updating') }}</x-loading-banner>

        <div class="hidden overflow-x-auto border-y border-border bg-white lg:block">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-border bg-surface-muted text-content-muted">
                    <tr>
                        <th scope="col" class="px-5 py-3 text-xs font-medium">{{ __('app.receipts.col_progressive') }}</th>
                        <th scope="col" class="px-5 py-3 text-xs font-medium">{{ __('app.receipts.col_date') }}</th>
                        <th scope="col" class="px-5 py-3 text-xs font-medium">{{ __('app.receipts.col_description') }}</th>
                        <th scope="col" class="px-5 py-3 text-xs font-medium">{{ __('app.receipts.col_transaction') }}</th>
                        <th scope="col" class="px-5 py-3 text-xs font-medium">{{ __('app.receipts.col_status') }}</th>
                        <th scope="col" class="px-5 py-3 text-right text-xs font-medium">{{ __('app.receipts.col_total') }}</th>
                        <th scope="col" class="w-14 px-3 py-3 text-right text-xs font-medium"><span class="sr-only">{{ __('app.receipts.col_actions') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($receipts as $receipt)
                        <tr wire:key="receipts-{{ $receipt->id }}" class="hover:bg-surface-muted/70">
                            <td class="px-5 py-4 align-top tabular-nums text-content-muted">{{ $receipt->progressive_number }}</td>
                            <td class="px-5 py-4 align-top">
                                <x-app-link :href="route('receipts.edit', $receipt)" class="rounded font-medium text-content transition hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                    {{ $receipt->date->format('d/m/Y') }}
                                </x-app-link>
                            </td>
                            <td class="px-5 py-4 align-top text-content">{{ $receipt->description ?: '—' }}</td>
                            <td class="px-5 py-4 align-top text-content-muted">{{ $receipt->transaction_number ?: '—' }}</td>
                            <td class="px-5 py-4 align-top whitespace-nowrap">
                                <x-badge :value="$receipt->status->label()" :variant="$receipt->status->badgeVariant()" />
                            </td>
                            <td class="px-5 py-4 align-top text-right font-semibold tabular-nums text-content">{{ $this->currency((int) $receipt->gross_cents) }}</td>
                            <td class="px-3 py-4 align-top text-right">
                                <x-receipts.daily-receipt-actions :receipt="$receipt" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-empty-state
                                    :title="$hasFilters ? __('app.receipts.empty_filtered') : __('app.receipts.empty_title')"
                                    :body="$hasFilters ? null : __('app.receipts.empty_body')"
                                >
                                    @if(! $hasFilters)
                                        <x-slot:actions>
                                            <x-button :label="__('app.receipts.new')" :link="route('receipts.create')" size="cta" />
                                        </x-slot:actions>
                                    @endif
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="space-y-3 lg:hidden">
            @forelse($receipts as $receipt)
                <article wire:key="receipts-mobile-{{ $receipt->id }}" class="border border-border bg-white p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <x-app-link :href="route('receipts.edit', $receipt)" class="font-medium text-content">
                                #{{ $receipt->progressive_number }} · {{ $receipt->date->format('d/m/Y') }}
                            </x-app-link>
                            <p class="mt-1 text-xs text-content-muted">
                                {{ $receipt->description ?: '—' }}
                                @if($receipt->transaction_number)
                                    · {{ $receipt->transaction_number }}
                                @endif
                            </p>
                        </div>
                        <p class="font-semibold tabular-nums text-content">{{ $this->currency((int) $receipt->gross_cents) }}</p>
                    </div>
                </article>
            @empty
                <x-empty-state
                    :title="$hasFilters ? __('app.receipts.empty_filtered') : __('app.receipts.empty_title')"
                    :body="$hasFilters ? null : __('app.receipts.empty_body')"
                />
            @endforelse
        </div>

        <div>{{ $receipts->links() }}</div>
    </div>
</section>
