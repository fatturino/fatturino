@props([
    'netTotal',
    'vatTotal',
    'grossTotal' => null,
    'netDue' => null,
    'fundAmount' => 0,
    'fundPercent' => null,
    'stampDutyAmount' => 0,
    'stampDutyLabel' => null,
    'withholdingAmount' => 0,
    'withholdingPercent' => null,
    'splitPaymentAmount' => 0,
    'note' => null,
    'variant' => 'default',
    'sticky' => true,
])

@php
    $stampDutyLabel ??= __('app.documents.form.stamp_duty_line');
@endphp

<article @class([
    'rounded-xl border bg-white p-5',
    'sticky top-20' => $sticky,
    'border-border-light shadow-[var(--shadow-card)]' => $variant !== 'editor',
    'border-border' => in_array($variant, ['editor', 'sales-editor'], true),
])>
    <h2 @class(['text-content', 'font-semibold' => in_array($variant, ['editor', 'sales-editor'], true), 'font-bold' => ! in_array($variant, ['editor', 'sales-editor'], true)])>{{ __('app.documents.form.summary_heading') }}</h2>
    <dl class="mt-4 space-y-3 text-sm">
        <div class="flex justify-between"><dt>{{ __('app.documents.form.net_total') }}</dt><dd @class(['tabular-nums', 'font-medium' => $variant === 'editor', 'font-bold' => $variant !== 'editor'])>€ {{ number_format($netTotal, 2, ',', '.') }}</dd></div>
        @if($fundAmount > 0)<div class="flex justify-between"><dt>{{ __('app.invoices.fund_label') }}{{ $fundPercent ? ' ('.$fundPercent.'%)' : '' }}</dt><dd @class(['tabular-nums', 'font-medium' => $variant === 'editor', 'font-bold' => $variant !== 'editor'])>€ {{ number_format($fundAmount, 2, ',', '.') }}</dd></div>@endif
        <div class="flex justify-between"><dt>{{ __('app.invoices.vat_total') }}</dt><dd @class(['tabular-nums', 'font-medium' => $variant === 'editor', 'font-bold' => $variant !== 'editor'])>€ {{ number_format($vatTotal, 2, ',', '.') }}</dd></div>
        @if($stampDutyAmount > 0)<div class="flex justify-between"><dt>{{ $stampDutyLabel }}</dt><dd @class(['tabular-nums', 'font-medium' => $variant === 'editor', 'font-bold' => $variant !== 'editor'])>€ {{ number_format($stampDutyAmount, 2, ',', '.') }}</dd></div>@endif
        @if($netDue !== null)
            <div @class(['flex justify-between border-t pt-3 text-base', 'border-border' => $variant === 'editor', 'border-border-light' => $variant !== 'editor'])><dt @class(['font-semibold' => $variant === 'editor', 'font-bold' => $variant !== 'editor'])>{{ __('app.documents.form.document_total') }}</dt><dd @class(['tabular-nums', 'font-semibold' => $variant === 'editor', 'font-bold' => $variant !== 'editor'])>€ {{ number_format($grossTotal ?? ($netTotal + $vatTotal + $fundAmount + $stampDutyAmount), 2, ',', '.') }}</dd></div>
            @if($withholdingAmount > 0)<div class="flex justify-between text-content-muted"><dt>{{ __('app.documents.form.withholding_short') }}{{ $withholdingPercent ? ' ('.$withholdingPercent.'%)' : '' }}</dt><dd class="tabular-nums">-€ {{ number_format($withholdingAmount, 2, ',', '.') }}</dd></div>@endif
            @if($splitPaymentAmount > 0)<div class="flex justify-between text-content-muted"><dt>{{ __('app.invoices.split_payment_vat_line') }}</dt><dd class="tabular-nums">-€ {{ number_format($splitPaymentAmount, 2, ',', '.') }}</dd></div>@endif
            <div class="flex justify-between pt-1 text-base"><dt @class(['font-semibold' => $variant === 'editor', 'font-bold' => $variant !== 'editor'])>{{ __('app.documents.form.total_to_pay') }}</dt><dd @class(['tabular-nums', 'font-semibold' => $variant === 'editor', 'font-bold' => $variant !== 'editor'])>€ {{ number_format($netDue, 2, ',', '.') }}</dd></div>
        @else
            <div @class(['flex justify-between border-t pt-3 text-base', 'border-border' => $variant === 'editor', 'border-border-light' => $variant !== 'editor'])><dt @class(['font-semibold' => $variant === 'editor', 'font-bold' => $variant !== 'editor'])>{{ __('app.documents.form.grand_total_short') }}</dt><dd @class(['tabular-nums', 'font-semibold' => $variant === 'editor', 'font-bold' => $variant !== 'editor'])>€ {{ number_format($grossTotal ?? ($netTotal + $vatTotal), 2, ',', '.') }}</dd></div>
        @endif
    </dl>
    @if($note)<p class="mt-4 text-xs text-content-muted">{{ $note }}</p>@endif
</article>
