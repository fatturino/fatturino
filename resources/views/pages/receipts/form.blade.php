<?php

use App\Enums\FiscalRegime;
use App\Enums\VatRate;
use App\Models\DailyReceipt;
use App\Services\DailyReceiptWriter;
use App\Settings\CompanySettings;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::app')] class extends Component {
    public ?int $receiptId = null;

    public ?string $publicId = null;

    public ?int $progressiveNumber = null;

    public ?int $progressiveYear = null;

    public string $status = 'confirmed';

    public string $regime = 'RF01';

    /** @var list<array{date: string, description: string, gross_euros: string, vat_rate: string, transaction_number: string, notes: string}> */
    public array $rows = [];

    public function mount(?DailyReceipt $dailyReceipt = null): void
    {
        $this->regime = $this->currentCompanyRegime()->value;

        if ($dailyReceipt?->exists) {
            $this->receiptId = $dailyReceipt->id;
            $this->publicId = $dailyReceipt->public_id;
            $this->progressiveNumber = $dailyReceipt->progressive_number;
            $this->progressiveYear = $dailyReceipt->progressive_year;
            $this->status = $dailyReceipt->status->value;
            $this->regime = $dailyReceipt->regime_at_save->value;
            $this->rows = [[
                'date' => $dailyReceipt->date->format('Y-m-d'),
                'description' => (string) ($dailyReceipt->description ?? ''),
                'gross_euros' => number_format(((int) $dailyReceipt->gross_cents) / 100, 2, ',', ''),
                'vat_rate' => $dailyReceipt->vat_rate?->value ?? VatRate::R22->value,
                'transaction_number' => (string) ($dailyReceipt->transaction_number ?? ''),
                'notes' => (string) ($dailyReceipt->notes ?? ''),
            ]];
        } else {
            $this->addRow();
        }
    }

    public function addRow(): void
    {
        $this->rows[] = $this->emptyRow();
    }

    public function removeRow(int $index): void
    {
        if ($this->receiptId !== null) {
            return;
        }

        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);

        if ($this->rows === []) {
            $this->addRow();
        }
    }

    public function liveTotalCents(): int
    {
        $total = 0;
        foreach ($this->rows as $row) {
            $total += $this->eurosToCents($row['gross_euros'] ?? '0');
        }

        return $total;
    }

    public function currency(int $cents): string
    {
        return '€ '.number_format($cents / 100, 2, ',', '.');
    }

    public function save(DailyReceiptWriter $writer): mixed
    {
        $validated = $this->validate($this->rules());

        try {
            if ($this->receiptId !== null) {
                $row = $validated['rows'][0];
                $payload = [
                    'public_id' => $this->publicId,
                    'date' => $row['date'],
                    'status' => $validated['status'],
                    'regime' => $this->regime,
                    'description' => $row['description'] ?: null,
                    'gross_cents' => $this->eurosToCents($row['gross_euros'] ?? '0'),
                    'transaction_number' => $row['transaction_number'] ?: null,
                    'notes' => $row['notes'] ?: null,
                ];
                if (! $this->isRf19()) {
                    $payload['vat_rate'] = $row['vat_rate'];
                }

                $writer->save(DailyReceipt::query()->findOrFail($this->receiptId), $payload);
            } else {
                $batch = array_map(function (array $row) {
                    $payload = [
                        'date' => $row['date'],
                        'description' => $row['description'] ?: null,
                        'gross_cents' => $this->eurosToCents($row['gross_euros'] ?? '0'),
                        'transaction_number' => $row['transaction_number'] ?: null,
                        'notes' => $row['notes'] ?: null,
                    ];
                    if (! $this->isRf19()) {
                        $payload['vat_rate'] = $row['vat_rate'];
                    }

                    return $payload;
                }, $validated['rows']);

                $writer->createMany($batch, $validated['status'], $this->regime);
            }
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'rows' => $exception->getMessage(),
            ]);
        }

        session()->flash('success', __('app.receipts.saved'));

        return $this->redirectRoute('receipts.index', navigate: true);
    }

    public function retailVatRates(): array
    {
        return array_values(array_filter(
            VatRate::options(),
            fn (array $option) => in_array($option['id'], [
                VatRate::R22->value,
                VatRate::R10->value,
                VatRate::R5->value,
                VatRate::R4->value,
            ], true)
        ));
    }

    public function isRf19(): bool
    {
        return $this->regime === FiscalRegime::RF19->value;
    }

    public function isEditing(): bool
    {
        return $this->receiptId !== null;
    }

    protected function rules(): array
    {
        $rules = [
            'status' => ['required', 'in:draft,confirmed'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.date' => ['required', 'date'],
            'rows.*.description' => ['nullable', 'string', 'max:255'],
            'rows.*.gross_euros' => ['required', 'string', 'max:20'],
            'rows.*.transaction_number' => ['nullable', 'string', 'max:255'],
            'rows.*.notes' => ['nullable', 'string', 'max:5000'],
        ];

        if (! $this->isRf19()) {
            $rules['rows.*.vat_rate'] = ['required', Rule::in([
                VatRate::R22->value,
                VatRate::R10->value,
                VatRate::R5->value,
                VatRate::R4->value,
            ])];
        }

        if ($this->isEditing()) {
            $rules['rows'] = ['required', 'array', 'size:1'];
        }

        return $rules;
    }

    private function currentCompanyRegime(): FiscalRegime
    {
        $regime = FiscalRegime::tryFrom(app(CompanySettings::class)->company_fiscal_regime);

        return in_array($regime, [FiscalRegime::RF01, FiscalRegime::RF19], true)
            ? $regime
            : FiscalRegime::RF01;
    }

    /**
     * @return array{date: string, description: string, gross_euros: string, vat_rate: string, transaction_number: string, notes: string}
     */
    private function emptyRow(): array
    {
        return [
            'date' => now()->toDateString(),
            'description' => '',
            'gross_euros' => '',
            'vat_rate' => VatRate::R22->value,
            'transaction_number' => '',
            'notes' => '',
        ];
    }

    private function eurosToCents(?string $value): int
    {
        $normalized = str_replace(['.', ' '], '', (string) $value);
        $normalized = str_replace(',', '.', $normalized);
        if ($normalized === '' || ! is_numeric($normalized)) {
            return 0;
        }

        return (int) round(((float) $normalized) * 100);
    }
};
?>

<x-slot:header>
    <div>
        <p class="text-xs font-medium text-content-muted">{{ __('app.nav.tax') }}</p>
        <h1 class="text-lg font-semibold text-content">
            {{ $this->isEditing() ? __('app.receipts.edit_title') : __('app.receipts.create_title') }}
        </h1>
    </div>
</x-slot:header>

@php
    $fieldClass = 'input-field block h-11 w-full';
    $statusOptions = collect(\App\Enums\DailyReceiptStatus::cases())
        ->mapWithKeys(fn (\App\Enums\DailyReceiptStatus $statusOption) => [$statusOption->value => $statusOption->label()])
        ->all();
    $vatRateOptions = $this->retailVatRates();
@endphp

<section class="space-y-8">
    <x-alert variant="info" :title="__('app.receipts.disclaimer_lead')">
        {{ __('app.receipts.disclaimer_body') }}
    </x-alert>

    <form wire:submit="save" class="space-y-5 border border-border bg-white p-5 sm:p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div class="grid w-full gap-3 sm:max-w-xs">
                <x-select
                    :label="__('app.receipts.field_status')"
                    wire:model="status"
                    :options="$statusOptions"
                />
            </div>
            <p class="text-xs text-content-muted sm:pb-2">
                {{ __('app.receipts.regime_at_save', ['regime' => $regime]) }}
                @if($this->isEditing() && $progressiveNumber)
                    · {{ __('app.receipts.field_progressive') }}: {{ $progressiveNumber }}/{{ $progressiveYear }}
                @else
                    · {{ __('app.receipts.progressive_on_save') }}
                @endif
            </p>
        </div>

        <div class="space-y-3">
            <div class="flex items-center justify-between gap-3">
                <p class="text-sm font-medium text-content">{{ __('app.receipts.sales_title') }}</p>
                @if(! $this->isEditing())
                    <x-button type="button" :label="__('app.receipts.add_sale')" wire:click="addRow" variant="secondary" size="sm" />
                @endif
            </div>

            @error('rows') <span class="block text-xs text-danger">{{ $message }}</span> @enderror

            <div class="overflow-x-auto border border-border">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-border bg-surface-muted text-content-muted">
                        <tr>
                            <th scope="col" class="whitespace-nowrap px-3 py-2.5 text-xs font-medium">{{ __('app.receipts.col_date') }}</th>
                            <th scope="col" class="min-w-48 px-3 py-2.5 text-xs font-medium">{{ __('app.receipts.col_description') }}</th>
                            <th scope="col" class="min-w-28 whitespace-nowrap px-3 py-2.5 text-xs font-medium">{{ __('app.receipts.col_total') }}</th>
                            @if(! $this->isRf19())
                                <th scope="col" class="min-w-44 px-3 py-2.5 text-xs font-medium">{{ __('app.receipts.col_vat_rate') }}</th>
                            @endif
                            <th scope="col" class="min-w-40 px-3 py-2.5 text-xs font-medium">{{ __('app.receipts.col_transaction') }}</th>
                            <th scope="col" class="min-w-40 px-3 py-2.5 text-xs font-medium">{{ __('app.receipts.col_notes') }}</th>
                            @if(! $this->isEditing())
                                <th scope="col" class="w-24 px-3 py-2.5 text-xs font-medium"><span class="sr-only">{{ __('app.receipts.col_actions') }}</span></th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach($rows as $index => $row)
                            <tr wire:key="receipt-row-{{ $index }}">
                                <td class="px-3 py-2.5 align-middle">
                                    <input type="date" wire:model="rows.{{ $index }}.date" class="{{ $fieldClass }}" required>
                                    @error('rows.'.$index.'.date') <span class="mt-1 block text-xs text-danger">{{ $message }}</span> @enderror
                                </td>
                                <td class="px-3 py-2.5 align-middle">
                                    <input type="text" wire:model="rows.{{ $index }}.description" class="{{ $fieldClass }}" placeholder="{{ __('app.receipts.description_placeholder') }}">
                                    @error('rows.'.$index.'.description') <span class="mt-1 block text-xs text-danger">{{ $message }}</span> @enderror
                                </td>
                                <td class="px-3 py-2.5 align-middle">
                                    <input type="text" wire:model.live="rows.{{ $index }}.gross_euros" class="{{ $fieldClass }}" inputmode="decimal" placeholder="0,00">
                                    @error('rows.'.$index.'.gross_euros') <span class="mt-1 block text-xs text-danger">{{ $message }}</span> @enderror
                                </td>
                                @if(! $this->isRf19())
                                    <td class="px-3 py-2.5 align-middle">
                                        {{-- Native select in-table: x-select dropdown is clipped/stacked under sibling cells --}}
                                        <select wire:model="rows.{{ $index }}.vat_rate" class="{{ $fieldClass }}">
                                            @foreach($vatRateOptions as $rate)
                                                <option value="{{ $rate['id'] }}">{{ $rate['name'] }}</option>
                                            @endforeach
                                        </select>
                                        @error('rows.'.$index.'.vat_rate') <span class="mt-1 block text-xs text-danger">{{ $message }}</span> @enderror
                                    </td>
                                @endif
                                <td class="px-3 py-2.5 align-middle">
                                    <input type="text" wire:model="rows.{{ $index }}.transaction_number" class="{{ $fieldClass }}" placeholder="{{ __('app.receipts.transaction_placeholder') }}">
                                    @error('rows.'.$index.'.transaction_number') <span class="mt-1 block text-xs text-danger">{{ $message }}</span> @enderror
                                </td>
                                <td class="px-3 py-2.5 align-middle">
                                    <input type="text" wire:model="rows.{{ $index }}.notes" class="{{ $fieldClass }}">
                                    @error('rows.'.$index.'.notes') <span class="mt-1 block text-xs text-danger">{{ $message }}</span> @enderror
                                </td>
                                @if(! $this->isEditing())
                                    <td class="px-3 py-2.5 align-middle text-right">
                                        <x-button type="button" :label="__('app.receipts.remove_sale')" wire:click="removeRow({{ $index }})" variant="ghost" size="sm" />
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex items-center justify-between rounded-lg bg-surface-muted px-4 py-3">
            <span class="text-sm font-medium text-content">{{ __('app.receipts.field_total') }}</span>
            <span class="text-base font-semibold tabular-nums text-content">{{ $this->currency($this->liveTotalCents()) }}</span>
        </div>

        <div class="flex flex-wrap gap-3">
            <x-button type="submit" :label="__('app.common.save')" size="cta" spinner="save" />
            <x-button :label="__('app.common.cancel')" :link="route('receipts.index')" variant="ghost" size="cta" />
        </div>
    </form>
</section>
