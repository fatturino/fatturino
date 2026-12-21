@props([
    'line',
    'index',
    'linesCount',
    'readOnly' => false,
    'lineTotal' => 0,
    'hasDiscount' => false,
    'vatDisabled' => false,
    'variant' => 'default',
])

@if($variant === 'sales-editor')
    @php($detailsId = 'sales-line-'.$line['key'].'-details')
    <div wire:key="line-{{ $line['key'] }}" class="py-4 2xl:grid 2xl:grid-cols-[minmax(18rem,1fr)_4.5rem_7.5rem_6.5rem_7.5rem_4.5rem] 2xl:items-start 2xl:gap-3">
        <div>
            <label class="text-xs font-medium text-content-muted 2xl:sr-only" for="sales-line-{{ $line['key'] }}-description">{{ __('app.invoices.line_description') }}</label>
            <textarea id="sales-line-{{ $line['key'] }}-description" wire:model.blur="lines.{{ $index }}.description" @disabled($readOnly) rows="1" placeholder="{{ __('app.invoices.line_description') }}" class="mt-1 min-h-10 w-full resize-y rounded-lg border border-border-strong bg-white px-3 py-2 text-sm leading-5 text-content placeholder:text-text-muted focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 2xl:mt-0"></textarea>
            @error("lines.$index.description")<span class="mt-1 block text-xs text-danger">{{ $message }}</span>@enderror
        </div>

        <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-[4.5rem_7.5rem_minmax(0,1fr)_7.5rem_auto] 2xl:col-span-5 2xl:mt-0 2xl:contents">
            <label class="block text-xs font-medium text-content-muted 2xl:text-[0]">{{ __('app.invoices.line_quantity') }}
                <input wire:model.live.debounce.250ms="lines.{{ $index }}.quantity" @disabled($readOnly) type="number" min="0.01" step="0.01" class="mt-1 h-10 w-full rounded-lg border border-border-strong bg-white px-3 text-right text-sm tabular-nums text-content focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 2xl:mt-0">
                @error("lines.$index.quantity")<span class="mt-1 block text-xs text-danger 2xl:text-xs">{{ $message }}</span>@enderror
            </label>

            <label class="block text-xs font-medium text-content-muted 2xl:text-[0]">{{ __('app.invoices.line_price') }}
                <input wire:model.live.debounce.250ms="lines.{{ $index }}.unit_price" @disabled($readOnly) type="number" step="0.01" class="mt-1 h-10 w-full rounded-lg border border-border-strong bg-white px-3 text-right text-sm tabular-nums text-content focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 2xl:mt-0">
                @error("lines.$index.unit_price")<span class="mt-1 block text-xs text-danger 2xl:text-xs">{{ $message }}</span>@enderror
            </label>

            <div>
                <span class="text-xs font-medium text-content-muted 2xl:sr-only">{{ __('app.invoices.line_vat') }}</span>
                <x-select wire:model.change="lines.{{ $index }}.vat_rate" :disabled="$readOnly || $vatDisabled" :options="\App\Enums\VatRate::options()" />
                @error("lines.$index.vat_rate")<span class="mt-1 block text-xs text-danger">{{ $message }}</span>@enderror
            </div>

            <div>
                <span class="text-xs font-medium text-content-muted 2xl:sr-only">{{ __('app.documents.form.grand_total_short') }}</span>
                <div class="mt-1 flex h-10 items-center justify-end rounded-lg bg-surface-muted px-3 text-sm font-semibold tabular-nums text-content 2xl:mt-0">€ {{ number_format($lineTotal, 2, ',', '.') }}</div>
            </div>

            @unless($readOnly)
                <div class="col-span-2 flex items-end justify-end gap-1 sm:col-auto 2xl:items-center">
                    <div class="tooltip tooltip-left" data-tip="{{ ($line['details_enabled'] ?? false) ? __('app.documents.form.line_details_tooltip_hide') : __('app.documents.form.line_details_tooltip_show') }}">
                        <button type="button" wire:click="toggleLineDetails({{ $index }})" class="inline-flex size-10 items-center justify-center rounded-lg text-content-muted transition hover:bg-primary-subtle hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20" aria-controls="{{ $detailsId }}" aria-expanded="{{ ($line['details_enabled'] ?? false) ? 'true' : 'false' }}" aria-label="{{ ($line['details_enabled'] ?? false) ? __('app.documents.form.line_details_tooltip_hide') : __('app.documents.form.line_details_tooltip_show') }}"><x-icon name="o-adjustments-horizontal" class="size-4" /></button>
                    </div>
                    <div class="tooltip tooltip-left" data-tip="{{ __('app.documents.form.remove_line') }}">
                        <button type="button" wire:click="removeLine({{ $index }})" @disabled($linesCount === 1) class="inline-flex size-10 items-center justify-center rounded-lg text-danger transition hover:bg-danger/5 focus:outline-none focus:ring-2 focus:ring-danger/20 disabled:cursor-not-allowed disabled:opacity-30" aria-label="{{ __('app.documents.form.remove_line') }}"><x-icon name="o-trash" class="size-4" /></button>
                    </div>
                </div>
            @endunless
        </div>

        @if($line['details_enabled'] ?? false)
            <div id="{{ $detailsId }}" class="col-span-full mt-4 grid gap-3 border-t border-border pt-4 sm:grid-cols-2">
                <label class="text-xs font-medium text-content-muted">{{ __('app.documents.form.unit_of_measure') }}
                    <input wire:model.blur="lines.{{ $index }}.unit_of_measure" @disabled($readOnly) placeholder="{{ __('app.documents.form.unit_of_measure_placeholder') }}" class="mt-1 h-10 w-full rounded-lg border border-border-strong bg-white px-3 text-sm text-content focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </label>
                @if($hasDiscount)
                    <label class="text-xs font-medium text-content-muted">{{ __('app.invoices.line_discount') }}
                        <span class="float-right"><input wire:model.change="lines.{{ $index }}.discount_enabled" @disabled($readOnly) type="checkbox" class="peer sr-only"><span class="inline-block h-5 w-8 rounded-full bg-surface-muted align-middle transition-colors peer-checked:bg-primary before:inline-block before:size-3 before:translate-x-1 before:rounded-full before:bg-white before:transition-transform before:content-[''] peer-checked:before:translate-x-4"></span></span>
                        <input wire:model.live.debounce.250ms="lines.{{ $index }}.discount_percent" @disabled($readOnly || !($line['discount_enabled'] ?? false)) type="number" min="0" max="100" step="0.01" class="mt-1 h-10 w-full rounded-lg border border-border-strong bg-white px-3 text-right text-sm tabular-nums text-content focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:bg-surface-muted">
                    </label>
                @endif
            </div>
        @endif
    </div>
@elseif($variant === 'editor')
    <div wire:key="line-{{ $line['key'] }}" class="py-4 xl:grid xl:grid-cols-[minmax(10rem,1fr)_4.5rem_5.5rem_6rem_6rem_4rem] xl:gap-3">
        <label class="block text-xs font-medium text-content-muted xl:text-[0]">{{ __('app.invoices.line_description') }}<input wire:model.blur="lines.{{ $index }}.description" @disabled($readOnly) placeholder="{{ __('app.invoices.line_description') }}" class="mt-1 h-10 w-full rounded-lg border border-border-strong bg-white px-3 text-sm text-content placeholder:text-text-muted focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 xl:mt-0">@error("lines.$index.description")<span class="mt-1 block text-xs text-danger xl:text-xs">{{ $message }}</span>@enderror</label>
        <label class="mt-3 block text-xs font-medium text-content-muted xl:mt-0 xl:text-[0]">{{ __('app.invoices.line_quantity') }}<input wire:model.live.debounce.250ms="lines.{{ $index }}.quantity" @disabled($readOnly) type="number" min="0.01" step="0.01" class="mt-1 h-10 w-full rounded-lg border border-border-strong bg-white px-3 text-sm tabular-nums text-content focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 xl:mt-0"></label>
        <label class="mt-3 block text-xs font-medium text-content-muted xl:mt-0 xl:text-[0]">{{ __('app.invoices.line_price') }}<input wire:model.live.debounce.250ms="lines.{{ $index }}.unit_price" @disabled($readOnly) type="number" step="0.01" class="mt-1 h-10 w-full rounded-lg border border-border-strong bg-white px-3 text-sm tabular-nums text-content focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 xl:mt-0"></label>
        <div class="mt-3 xl:mt-0"><span class="text-xs font-medium text-content-muted xl:sr-only">{{ __('app.invoices.line_vat') }}</span><x-select wire:model.change="lines.{{ $index }}.vat_rate" :disabled="$readOnly || $vatDisabled" :options="\App\Enums\VatRate::options()" /></div>
        <div class="mt-3 xl:mt-0"><span class="text-xs font-medium text-content-muted xl:sr-only">{{ __('app.documents.form.grand_total_short') }}</span><div class="mt-1 flex h-10 items-center justify-end rounded-lg bg-surface-muted px-3 text-sm font-medium tabular-nums text-content xl:mt-0">€ {{ number_format($lineTotal, 2, ',', '.') }}</div></div>
        @unless($readOnly)<div class="mt-3 flex items-center justify-end gap-1 xl:mt-0"><button type="button" wire:click="toggleLineDetails({{ $index }})" class="inline-flex h-9 items-center rounded-lg px-2 text-sm font-medium text-primary transition hover:bg-primary-subtle focus:outline-none focus:ring-2 focus:ring-primary/20" aria-expanded="{{ ($line['details_enabled'] ?? false) ? 'true' : 'false' }}">{{ ($line['details_enabled'] ?? false) ? __('app.documents.form.line_details_less') : __('app.documents.form.line_details_show') }}</button><button type="button" wire:click="removeLine({{ $index }})" @disabled($linesCount === 1) class="inline-flex size-9 items-center justify-center rounded-lg text-danger transition hover:bg-danger/5 focus:outline-none focus:ring-2 focus:ring-danger/20 disabled:cursor-not-allowed disabled:opacity-30" aria-label="{{ __('app.documents.form.remove_line') }}"><x-icon name="o-trash" class="size-4" /></button></div>@endunless
        @if($line['details_enabled'] ?? false)
            <div class="col-span-full mt-3 grid gap-3 border-t border-border pt-3 sm:grid-cols-3">
                <label class="text-xs font-medium text-content-muted">{{ __('app.documents.form.unit_of_measure') }}<input wire:model.blur="lines.{{ $index }}.unit_of_measure" @disabled($readOnly) placeholder="{{ __('app.documents.form.unit_of_measure_short') }}" class="mt-1 h-10 w-full rounded-lg border border-border-strong bg-white px-3 text-sm text-content focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"></label>
                @if($hasDiscount)<label class="text-xs font-medium text-content-muted">{{ __('app.invoices.line_discount') }}<span class="float-right"><input wire:model.change="lines.{{ $index }}.discount_enabled" @disabled($readOnly) type="checkbox" class="peer sr-only"><span class="inline-block h-5 w-8 rounded-full bg-surface-muted align-middle transition-colors peer-checked:bg-primary before:inline-block before:size-3 before:translate-x-1 before:rounded-full before:bg-white before:transition-transform before:content-[''] peer-checked:before:translate-x-4"></span></span><input wire:model.live.debounce.250ms="lines.{{ $index }}.discount_percent" @disabled($readOnly || !($line['discount_enabled'] ?? false)) type="number" min="0" max="100" step="0.01" class="mt-1 h-10 w-full rounded-lg border border-border-strong bg-white px-3 text-sm disabled:bg-surface-muted"></label>@endif
            </div>
        @endif
    </div>
@else
    <div wire:key="line-{{ $line['key'] }}" class="space-y-2 rounded-md border border-border-light bg-surface-muted p-3">
        <div class="grid gap-2 sm:grid-cols-[minmax(0,1fr)_10rem]"><label class="text-xs text-content-muted">{{ __('app.invoices.line_description') }}<input wire:model.blur="lines.{{ $index }}.description" @disabled($readOnly) placeholder="{{ __('app.invoices.line_description') }}" class="mt-1 h-10 w-full rounded-md border border-border bg-white px-2 text-sm">@error("lines.$index.description")<span class="text-xs text-danger">{{ $message }}</span>@enderror</label><div><span class="text-xs text-content-muted">{{ __('app.documents.form.line_total') }}</span><div class="mt-1 h-10 rounded-md border border-border-light bg-white px-2 py-2 text-right text-sm font-semibold tabular-nums">€ {{ number_format($lineTotal, 2, ',', '.') }}</div></div></div>
        <div class="grid gap-2 sm:grid-cols-[10rem_minmax(0,1fr)_auto]"><label class="text-xs text-content-muted">{{ __('app.documents.form.line_amount') }}<input wire:model.live.debounce.250ms="lines.{{ $index }}.unit_price" @disabled($readOnly) type="number" step="0.01" class="mt-1 h-10 w-full rounded-md border border-border bg-white px-2 text-sm"></label><label class="text-xs text-content-muted">{{ __('app.invoices.line_vat') }}<x-select wire:model.change="lines.{{ $index }}.vat_rate" :disabled="$readOnly || $vatDisabled" :options="\App\Enums\VatRate::options()" /></label>@unless($readOnly)<div class="flex items-end gap-3"><button type="button" wire:click="toggleLineDetails({{ $index }})" class="h-10 whitespace-nowrap text-sm font-semibold text-primary">{{ ($line['details_enabled'] ?? false) ? __('app.documents.form.line_details_hide') : __('app.documents.form.line_details_show') }}</button><button type="button" wire:click="removeLine({{ $index }})" @disabled($linesCount === 1) class="h-10 whitespace-nowrap text-sm text-danger disabled:opacity-30">{{ __('app.documents.form.remove_line_short') }}</button></div>@endunless</div>
        @if($line['details_enabled'] ?? false)
            <div @class(['grid gap-3 rounded-md border border-border-light bg-white p-3', 'sm:grid-cols-2' => ! $hasDiscount, 'sm:grid-cols-3' => $hasDiscount])>
                <label class="text-xs text-content-muted">{{ __('app.invoices.line_quantity') }}<input wire:model.live.debounce.250ms="lines.{{ $index }}.quantity" @disabled($readOnly) type="number" min="0.01" step="0.01" class="mt-1 h-10 w-full rounded-md border border-border bg-white px-2 text-sm"></label>
                <label class="text-xs text-content-muted">{{ __('app.documents.form.unit_of_measure') }}<input wire:model.blur="lines.{{ $index }}.unit_of_measure" @disabled($readOnly) placeholder="{{ __('app.documents.form.unit_of_measure_placeholder') }}" class="mt-1 h-10 w-full rounded-md border border-border bg-white px-2 text-sm"></label>
                @if($hasDiscount)
                    <fieldset class="min-w-0">
                        <div class="flex min-h-5 items-center justify-between gap-2">
                            <legend class="text-xs text-content-muted">{{ __('app.invoices.line_discount') }}</legend>
                            <div class="inline-flex items-center gap-2 text-xs font-medium text-content-muted {{ $readOnly ? 'opacity-60' : '' }}">
                                <span>{{ __('app.documents.form.discount_apply') }}</span>
                                <button type="button" role="switch" wire:click="toggleLineDiscount({{ $index }})" @disabled($readOnly) aria-checked="{{ ($line['discount_enabled'] ?? false) ? 'true' : 'false' }}" aria-label="{{ __('app.documents.form.discount_apply_aria') }}" @class(['relative h-6 w-10 rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-primary/20 focus:ring-offset-2 disabled:cursor-not-allowed', 'bg-primary' => $line['discount_enabled'] ?? false, 'bg-border-strong' => ! ($line['discount_enabled'] ?? false)])><span @class(['absolute left-1 top-1 size-4 rounded-full bg-white transition-transform', 'translate-x-4' => $line['discount_enabled'] ?? false])></span></button>
                            </div>
                        </div>
                        <input id="sales-line-{{ $line['key'] }}-discount" wire:model.live.debounce.250ms="lines.{{ $index }}.discount_percent" @disabled($readOnly || ! ($line['discount_enabled'] ?? false)) type="number" min="0" max="100" step="0.01" inputmode="decimal" aria-label="{{ __('app.documents.form.discount_percent_aria') }}" class="mt-1 h-10 w-full rounded-md border border-border bg-white px-2 text-sm disabled:cursor-not-allowed disabled:bg-surface-muted disabled:text-content-muted">
                        @error("lines.$index.discount_percent")<span class="mt-1 block text-xs text-danger">{{ $message }}</span>@enderror
                    </fieldset>
                @endif
            </div>
        @endif
    </div>
@endif