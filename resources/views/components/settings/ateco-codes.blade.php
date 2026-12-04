@props([
    'codes' => [],
])

@php
    use App\Enums\AtecoCode;
    use Illuminate\Support\Js;
@endphp

<div
    x-data="{
        selected: @entangle('company_ateco_codes'),
        query: '',
        results: [],
        loading: false,
        error: '',
        open: false,
        activeIndex: -1,
        timer: null,
        controller: null,
        labels: {{ Js::from(collect($codes)->mapWithKeys(fn ($code) => [$code => AtecoCode::label($code)])) }},
        coefficients: {{ Js::from(collect($codes)->mapWithKeys(fn ($code) => [$code => AtecoCode::coefficienti($code)])) }},
        formatCoefficienti(values) {
            if (!Array.isArray(values) || !values.length) return '';
            return values.map((value) => value + '%').join(' / ');
        },
        coefficientTitle(values) {
            if (!Array.isArray(values) || !values.length) return @js(__('app.settings.company.ateco_coefficiente_unknown'));
            if (values.length > 1) return @js(__('app.settings.company.ateco_coefficiente_ambiguous'));
            return @js(__('app.settings.company.ateco_coefficiente_label'));
        },
        get selectedEntries() {
            return this.selected.map((code) => {
                const coefficienti = this.coefficients[code] || [];
                return {
                    code,
                    label: this.labels[code] || code,
                    coefficienti,
                    coefficientLabel: this.formatCoefficienti(coefficienti),
                    coefficientTitle: this.coefficientTitle(coefficienti),
                };
            });
        },
        async search() {
            clearTimeout(this.timer);
            this.error = '';
            if (this.query.trim().length < 2) {
                this.results = [];
                this.open = this.query.length > 0;
                return;
            }
            this.timer = setTimeout(async () => {
                this.controller?.abort();
                this.controller = new AbortController();
                this.loading = true;
                this.open = true;
                try {
                    const response = await fetch('/api/v1/ateco/search?q=' + encodeURIComponent(this.query.trim()), {
                        credentials: 'same-origin',
                        signal: this.controller.signal,
                        headers: { Accept: 'application/json' },
                    });
                    if (!response.ok) throw new Error();
                    this.results = await response.json();
                    this.activeIndex = this.results.length ? 0 : -1;
                } catch (exception) {
                    if (exception.name !== 'AbortError') {
                        this.error = @js(__('app.settings.company.ateco_search_error'));
                        this.results = [];
                    }
                } finally {
                    this.loading = false;
                }
            }, 250);
        },
        choose(item) {
            if (!this.selected.includes(item.code)) this.selected.push(item.code);
            this.labels[item.code] = item.code + ' - ' + item.description;
            this.coefficients[item.code] = Array.isArray(item.coefficienti) ? item.coefficienti : [];
            this.query = '';
            this.results = [];
            this.open = false;
            this.$nextTick(() => this.$refs.search.focus());
        },
        remove(code) {
            this.selected = this.selected.filter((value) => value !== code);
        },
        move(amount) {
            if (!this.results.length) return;
            this.activeIndex = (this.activeIndex + amount + this.results.length) % this.results.length;
            this.$nextTick(() => document.getElementById('ateco-option-' + this.activeIndex)?.scrollIntoView({ block: 'nearest' }));
        },
    }"
    class="space-y-2"
>
    <label for="ateco-search" class="block text-sm font-medium text-content">{{ __('app.settings.company.ateco_section') }}</label>
    <p id="ateco-help" class="text-xs leading-5 text-content-muted">{{ __('app.settings.company.ateco_help') }}</p>
    <div class="relative">
        <input
            x-ref="search"
            id="ateco-search"
            x-model="query"
            x-on:input="search()"
            x-on:focus="open = true"
            x-on:keydown.escape="open = false"
            x-on:keydown.down.prevent="move(1)"
            x-on:keydown.up.prevent="move(-1)"
            x-on:keydown.enter.prevent="if (activeIndex >= 0) choose(results[activeIndex])"
            type="search"
            autocomplete="off"
            role="combobox"
            :aria-expanded="open"
            aria-controls="ateco-results"
            aria-describedby="ateco-help"
            placeholder="{{ __('app.settings.company.ateco_search_placeholder') }}"
            class="block h-11 w-full rounded-lg border border-border-strong bg-white px-3 text-sm text-content placeholder:text-text-muted focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
        >
        <div x-show="loading" class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-primary" role="status">
            <x-icon name="o-arrow-path" class="size-4 animate-spin" />
            <span class="sr-only">{{ __('app.settings.company.ateco_searching') }}</span>
        </div>
        <ul
            id="ateco-results"
            x-show="open && (query.length >= 2 || loading || error)"
            x-cloak
            x-on:click.outside="open = false"
            class="absolute z-20 mt-2 max-h-64 w-full overflow-y-auto rounded-xl border border-border bg-white p-1 shadow-[var(--shadow-elevated)]"
            role="listbox"
        >
            <template x-for="(item, index) in results" :key="item.code">
                <li
                    :id="'ateco-option-' + index"
                    role="option"
                    :aria-selected="activeIndex === index"
                    x-on:mouseenter="activeIndex = index"
                    x-on:click="choose(item)"
                    class="cursor-pointer rounded-lg px-3 py-2 text-sm text-content hover:bg-primary-subtle"
                    :class="{ 'bg-primary-subtle': activeIndex === index }"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <span class="font-semibold" x-text="item.code"></span>
                            <span class="ml-1 text-content-muted" x-text="item.description"></span>
                        </div>
                        <span
                            x-show="formatCoefficienti(item.coefficienti)"
                            class="shrink-0 rounded-md bg-white px-1.5 py-0.5 text-xs font-semibold text-primary"
                            :title="coefficientTitle(item.coefficienti)"
                            x-text="formatCoefficienti(item.coefficienti)"
                        ></span>
                    </div>
                </li>
            </template>
            <li x-show="!loading && !error && query.length >= 2 && !results.length" class="px-3 py-2 text-sm text-content-muted">
                {{ __('app.settings.company.ateco_no_results') }}
            </li>
            <li x-show="error" class="px-3 py-2 text-sm text-danger" role="alert" x-text="error"></li>
        </ul>
    </div>
    <div x-show="selectedEntries.length" x-cloak class="flex flex-wrap gap-2 pt-1" aria-live="polite">
        <template x-for="item in selectedEntries" :key="item.code">
            <span class="inline-flex max-w-full items-center gap-2 rounded-lg bg-primary-subtle py-1.5 pl-2.5 pr-1.5 text-xs font-medium text-content">
                <span class="min-w-0 truncate" x-text="item.label"></span>
                <span
                    x-show="item.coefficientLabel"
                    class="shrink-0 rounded-md bg-white px-1.5 py-0.5 font-semibold text-primary"
                    :title="item.coefficientTitle"
                    x-text="item.coefficientLabel"
                ></span>
                <button
                    type="button"
                    x-on:click="remove(item.code)"
                    class="inline-flex size-6 shrink-0 items-center justify-center rounded-md text-content-muted transition hover:bg-white hover:text-content focus:outline-none focus:ring-2 focus:ring-primary/20"
                    :aria-label="'{{ __('app.settings.company.ateco_remove') }} ' + item.label"
                >×</button>
            </span>
        </template>
    </div>
</div>
