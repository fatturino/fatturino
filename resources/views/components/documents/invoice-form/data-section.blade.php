@props(['title' => null, 'variant' => 'default'])

@php
    $title ??= __('app.documents.form.document_data_title');
@endphp

@if(in_array($variant, ['editor', 'sales-editor'], true))
    <section {{ $attributes->merge(['class' => '']) }}>
        {{ $slot }}
    </section>
@else
    <article {{ $attributes->merge(['class' => 'rounded-xl border border-border-light bg-white p-5 shadow-[var(--shadow-card)]']) }}>
        <h2 class="mb-5 text-base font-bold text-content">{{ $title }}</h2>
        {{ $slot }}
    </article>
@endif
