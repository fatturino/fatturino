@props([
    'locale' => 'it',
])

@php
    $locale = strtolower((string) $locale);
@endphp

<span {{ $attributes->class(['inline-flex shrink-0 overflow-hidden rounded-sm ring-1 ring-border/60']) }} aria-hidden="true">
    @switch($locale)
        @case('en')
            {{-- United Kingdom --}}
            <svg viewBox="0 0 60 40" class="size-5" xmlns="http://www.w3.org/2000/svg">
                <rect width="60" height="40" fill="#012169"/>
                <path d="M0 0 L60 40 M60 0 L0 40" stroke="#fff" stroke-width="8"/>
                <path d="M0 0 L60 40 M60 0 L0 40" stroke="#C8102E" stroke-width="5"/>
                <path d="M30 0 V40 M0 20 H60" stroke="#fff" stroke-width="13"/>
                <path d="M30 0 V40 M0 20 H60" stroke="#C8102E" stroke-width="7"/>
            </svg>
            @break
        @case('de')
            {{-- Germany --}}
            <svg viewBox="0 0 60 40" class="size-5" xmlns="http://www.w3.org/2000/svg">
                <rect width="60" height="13.34" fill="#000"/>
                <rect y="13.34" width="60" height="13.33" fill="#D00"/>
                <rect y="26.67" width="60" height="13.33" fill="#FFCE00"/>
            </svg>
            @break
        @default
            {{-- Italy --}}
            <svg viewBox="0 0 60 40" class="size-5" xmlns="http://www.w3.org/2000/svg">
                <rect width="20" height="40" fill="#009246"/>
                <rect x="20" width="20" height="40" fill="#fff"/>
                <rect x="40" width="20" height="40" fill="#CE2B37"/>
            </svg>
    @endswitch
</span>
