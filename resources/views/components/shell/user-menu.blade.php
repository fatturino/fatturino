@php
    $company = app(\App\Settings\CompanySettings::class);
    $fiscalRegime = \App\Enums\FiscalRegime::tryFrom($company->company_fiscal_regime)?->label()
        ?? __('app.locale.fiscal_regime_unset');
    $currentLocale = app()->getLocale();
    $availableLocales = config('app.available_locales', ['it', 'en']);
@endphp

<div
    x-data="{
        open: false,
        localeOpen: false,
        toggle() {
            this.open = !this.open;

            if (this.open) {
                this.$nextTick(() => this.$refs.firstMenuItem?.focus());
            } else {
                this.localeOpen = false;
            }
        },
        close(returnFocus = false) {
            this.open = false;
            this.localeOpen = false;

            if (returnFocus) {
                this.$nextTick(() => this.$refs.trigger?.focus());
            }
        },
        toggleLocale() {
            this.localeOpen = !this.localeOpen;

            if (this.localeOpen) {
                this.$nextTick(() => this.$refs.firstLocaleItem?.focus());
            }
        },
        onEscape() {
            if (! this.open) {
                return;
            }

            if (this.localeOpen) {
                this.localeOpen = false;
                this.$nextTick(() => this.$refs.localeTrigger?.focus());

                return;
            }

            this.close(true);
        },
    }"
    @keydown.escape.window="onEscape()"
    class="relative inline-block"
>
    <button
        x-ref="trigger"
        type="button"
        class="inline-flex max-w-64 items-center gap-2.5 rounded-lg px-2 py-1.5 text-left text-sm text-content transition hover:bg-surface-muted focus:outline-none focus:ring-2 focus:ring-primary/20 max-sm:size-11 max-sm:justify-center max-sm:p-0"
        aria-label="{{ __('app.nav.open_company_menu') }}"
        aria-controls="company-menu"
        :aria-expanded="open"
        @click="toggle()"
    >
        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary-subtle text-primary">
            <x-icon name="o-building-office-2" class="size-5" />
        </span>
        <span class="min-w-0 flex-1 max-sm:hidden">
            <span class="block truncate text-sm font-medium text-content">{{ $company->company_name }}</span>
            <span class="block truncate text-xs text-content-muted">{{ $fiscalRegime }}</span>
        </span>
        <x-icon name="o-chevron-down" class="size-4 shrink-0 text-content-muted max-sm:hidden" />
    </button>

    <div
        x-cloak
        x-show="open"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 scale-90"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-90"
        @click.away="close()"
        id="company-menu"
        aria-label="{{ __('app.nav.company_menu') }}"
        class="absolute right-0 z-50 mt-2 w-64 origin-top-right rounded-xl border border-border bg-white shadow-[var(--shadow-elevated)]"
    >
        <div class="divide-y divide-border">
            <div class="space-y-1 p-2.5">
                <x-app-link x-ref="firstMenuItem" :href="route('settings.company')" class="group flex min-h-11 items-center gap-2 rounded-lg border border-transparent px-2.5 py-2 text-sm font-medium text-content-muted transition hover:bg-primary-subtle hover:text-primary">
                    <x-icon name="o-cog-6-tooth" class="size-5 shrink-0 opacity-40 transition group-hover:opacity-70" />
                    <span class="grow">{{ __('app.nav.settings') }}</span>
                </x-app-link>
            </div>
            <div class="relative space-y-1 p-2.5">
                <button
                    x-ref="localeTrigger"
                    type="button"
                    class="group flex min-h-11 w-full items-center gap-2 rounded-lg border border-transparent px-2.5 py-2 text-left text-sm font-medium text-content-muted transition hover:bg-primary-subtle hover:text-primary"
                    aria-controls="locale-submenu"
                    :aria-expanded="localeOpen.toString()"
                    @click.stop="toggleLocale()"
                >
                    <x-locale-flag :locale="$currentLocale" />
                    <span class="min-w-0 grow">
                        <span class="block text-sm font-medium text-content">{{ __('app.locale.language') }}</span>
                        <span class="block truncate text-xs text-content-muted">{{ __('app.locale.'.$currentLocale) }}</span>
                    </span>
                    <span
                        class="shrink-0 opacity-40 transition group-hover:opacity-70"
                        :class="localeOpen ? 'rotate-90 max-sm:rotate-180' : ''"
                    >
                        <x-icon name="o-chevron-right" class="size-4 max-sm:hidden" />
                        <x-icon name="o-chevron-down" class="size-4 sm:hidden" />
                    </span>
                </button>

                <div
                    x-cloak
                    x-show="localeOpen"
                    x-transition:enter="transition ease-out duration-100"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-75"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    id="locale-submenu"
                    class="space-y-1 sm:absolute sm:right-full sm:top-0 sm:z-50 sm:mr-1 sm:w-56 sm:origin-top-right sm:rounded-xl sm:border sm:border-border sm:bg-white sm:p-2.5 sm:shadow-[var(--shadow-elevated)]"
                    @click.stop
                >
                    @foreach ($availableLocales as $locale)
                        @php
                            $isActive = $locale === $currentLocale;
                        @endphp
                        <form method="POST" action="{{ route('locale.update') }}">
                            @csrf
                            <input type="hidden" name="locale" value="{{ $locale }}">
                            <button
                                type="submit"
                                @if ($loop->first) x-ref="firstLocaleItem" @endif
                                @disabled($isActive)
                                @class([
                                    'group flex min-h-11 w-full items-center gap-2 rounded-lg border px-2.5 py-2 text-left text-sm font-medium transition',
                                    'border-primary/20 bg-primary-subtle text-primary' => $isActive,
                                    'border-transparent text-content-muted hover:bg-primary-subtle hover:text-primary' => ! $isActive,
                                ])
                                @if ($isActive) aria-current="true" @endif
                            >
                                <x-locale-flag :locale="$locale" />
                                <span class="grow">{{ __('app.locale.'.$locale) }}</span>
                                @if ($isActive)
                                    <x-icon name="o-check" class="size-4 shrink-0 text-primary" />
                                @endif
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
            <div class="space-y-1 p-2.5">
                <form method="POST" action="{{ route('logout') }}" data-posthog-logout>
                    @csrf
                    <button type="submit" class="group flex min-h-11 w-full items-center gap-2 rounded-lg border border-transparent px-2.5 py-2 text-left text-sm font-medium text-danger transition hover:bg-danger/5">
                        <x-icon name="o-arrow-right-start-on-rectangle" class="size-5 shrink-0 opacity-50 transition group-hover:opacity-80" />
                        <span class="grow">{{ __('app.nav.logout') }}</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
