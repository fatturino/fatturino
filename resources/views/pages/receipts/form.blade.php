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
    public ?int $dayId = null;

    public ?string $publicId = null;

    public string $date = '';

    public string $status = 'confirmed';

    public string $notes = '';

    public string $regime = 'RF01';

    /** @var list<array{description: string, gross_euros: string, vat_rate: string}> */
    public array $lines = [];

    public function mount(?DailyReceipt $dailyReceipt = null): void
    {
        if ($dailyReceipt?->exists) {
            $this->dayId = $dailyReceipt->id;
            $this->publicId = $dailyReceipt->public_id;
            $this->date = $dailyReceipt->date->format('Y-m-d');
            $this->status = $dailyReceipt->status->value;
            $this->notes = (string) ($dailyReceipt->notes ?? '');
            $this->regime = $dailyReceipt->regime_at_save->value;
            $this->lines = $dailyReceipt->lines->map(fn ($line) => [
                'description' => (string) ($line->description ?? ''),
                'gross_euros' => number_format(((int) $line->gross_cents) / 100, 2, ',', ''),
                'vat_rate' => $line->vat_rate?->value ?? VatRate::R22->value,
            ])->all();
        } else {
            $this->date = now()->toDateString();
            $this->regime = $this->currentCompanyRegime()->value;
            $this->addLine();
        }
    }

    public function addLine(): void
    {
        $this->lines[] = $this->emptyLine();
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
    }

    public function liveTotalCents(): int
    {
        $total = 0;
        foreach ($this->lines as $line) {
            $total += $this->eurosToCents($line['gross_euros'] ?? '0');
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
            $payload = [
                'public_id' => $this->publicId,
                'date' => $validated['date'],
                'status' => $validated['status'],
                'regime' => $this->regime,
                'notes' => $validated['notes'] ?: null,
                'lines' => array_map(function (array $line) {
                    $row = [
                        'description' => $line['description'] ?: null,
                        'gross_cents' => $this->eurosToCents($line['gross_euros'] ?? '0'),
                    ];
                    if (! $this->isRf19()) {
                        $row['vat_rate'] = $line['vat_rate'];
                    }

                    return $row;
                }, $validated['lines']),
            ];

            $day = $this->dayId
                ? DailyReceipt::query()->findOrFail($this->dayId)
                : null;
            $writer->save($day, $payload);
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'date' => $exception->getMessage() === 'A daily receipt closure already exists for this date.'
                    ? __('app.receipts.date_taken')
                    : $exception->getMessage(),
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

    protected function rules(): array
    {
        $rules = [
            'date' => [
                'required',
                'date',
                Rule::unique('daily_receipts', 'date')->ignore($this->dayId),
            ],
            'status' => ['required', 'in:draft,confirmed'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
            'lines.*.gross_euros' => ['required', 'string', 'max:20'],
        ];

        if (! $this->isRf19()) {
            $rules['lines.*.vat_rate'] = ['required', Rule::in([
                VatRate::R22->value,
                VatRate::R10->value,
                VatRate::R5->value,
                VatRate::R4->value,
            ])];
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
     * @return array{description: string, gross_euros: string, vat_rate: string}
     */
    private function emptyLine(): array
    {
        return [
            'description' => '',
            'gross_euros' => '',
            'vat_rate' => VatRate::R22->value,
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
            {{ $dayId ? __('app.receipts.edit_title') : __('app.receipts.create_title') }}
        </h1>
    </div>
</x-slot:header>

@php
    $fieldClass = 'input-field mt-1.5 block w-full';
    $statusOptions = collect(\App\Enums\DailyReceiptStatus::cases())
        ->mapWithKeys(fn (\App\Enums\DailyReceiptStatus $statusOption) => [$statusOption->value => $statusOption->label()])
        ->all();
@endphp

<section class="mx-auto max-w-3xl space-y-8">
    <x-alert variant="info" :title="__('app.receipts.disclaimer_lead')">
        {{ __('app.receipts.disclaimer_body') }}
    </x-alert>

    <form wire:submit="save" class="space-y-5 border border-border bg-white p-5 sm:p-6">
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block text-sm font-medium text-content">
                {{ __('app.receipts.field_date') }}
                <input type="date" wire:model="date" class="{{ $fieldClass }}" required>
                @error('date') <span class="mt-1 block text-xs text-danger">{{ $message }}</span> @enderror
            </label>
            <x-select
                :label="__('app.receipts.field_status')"
                wire:model="status"
                :options="$statusOptions"
            />
        </div>

        <p class="text-xs text-content-muted">
            {{ __('app.receipts.regime_at_save', ['regime' => $regime]) }}
        </p>

        <div class="space-y-3">
            <div class="flex items-center justify-between gap-3">
                <p class="text-sm font-medium text-content">{{ __('app.receipts.sales_title') }}</p>
                <x-button type="button" :label="__('app.receipts.add_sale')" wire:click="addLine" variant="secondary" size="sm" />
            </div>

            @error('lines') <span class="block text-xs text-danger">{{ $message }}</span> @enderror

            @foreach($lines as $index => $line)
                <div wire:key="sale-{{ $index }}" @class([
                    'grid gap-3 rounded-lg border border-border p-3',
                    'sm:grid-cols-3' => $this->isRf19(),
                    'sm:grid-cols-4' => ! $this->isRf19(),
                ])>
                    <label class="block text-sm font-medium text-content sm:col-span-2">
                        {{ __('app.receipts.field_description') }}
                        <input type="text" wire:model="lines.{{ $index }}.description" class="{{ $fieldClass }}" placeholder="{{ __('app.receipts.description_placeholder') }}">
                        @error('lines.'.$index.'.description') <span class="mt-1 block text-xs text-danger">{{ $message }}</span> @enderror
                    </label>
                    <label class="block text-sm font-medium text-content">
                        {{ __('app.receipts.field_gross') }}
                        <input type="text" wire:model.live="lines.{{ $index }}.gross_euros" class="{{ $fieldClass }}" inputmode="decimal" placeholder="0,00">
                        @error('lines.'.$index.'.gross_euros') <span class="mt-1 block text-xs text-danger">{{ $message }}</span> @enderror
                    </label>
                    @if(! $this->isRf19())
                        <x-select
                            :label="__('app.receipts.field_vat_rate')"
                            wire:model="lines.{{ $index }}.vat_rate"
                            :options="$this->retailVatRates()"
                        />
                    @endif
                    @if(count($lines) > 1)
                        <div class="sm:col-span-full">
                            <x-button type="button" :label="__('app.receipts.remove_sale')" wire:click="removeLine({{ $index }})" variant="ghost" size="sm" />
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="flex items-center justify-between rounded-lg bg-surface-muted px-4 py-3">
            <span class="text-sm font-medium text-content">{{ __('app.receipts.field_total') }}</span>
            <span class="text-base font-semibold tabular-nums text-content">{{ $this->currency($this->liveTotalCents()) }}</span>
        </div>

        <label class="block text-sm font-medium text-content">
            {{ __('app.receipts.field_notes') }}
            <textarea wire:model="notes" rows="3" class="{{ $fieldClass }}"></textarea>
        </label>

        <div class="flex flex-wrap gap-3">
            <x-button type="submit" :label="__('app.common.save')" size="cta" spinner="save" />
            <x-button :label="__('app.common.cancel')" :link="route('receipts.index')" variant="ghost" size="cta" />
        </div>
    </form>
</section>
