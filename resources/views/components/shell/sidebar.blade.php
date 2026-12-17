@blaze

<aside
    id="app-sidebar"
    x-trap.inert.noscroll="sidebarOpen && !isDesktop"
    :inert="!isDesktop && !sidebarOpen"
    :aria-hidden="(!isDesktop && !sidebarOpen).toString()"
    class="fatturino-sidebar fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col text-white transition-transform duration-300 lg:translate-x-0"
    :class="{ 'translate-x-0': sidebarOpen }"
    aria-label="{{ __('app.nav.main_navigation') }}"
>
    <div class="flex h-[4.5rem] items-center justify-between border-b border-white/10 px-6">
        <x-app-link :href="route('dashboard')" class="flex items-center"><img src="{{ asset('brand/logo-white.svg') }}" alt="Fatturino" class="h-8 w-auto"></x-app-link>
        <button x-ref="sidebarClose" type="button" class="inline-flex size-11 cursor-pointer items-center justify-center rounded-lg text-white/70 transition hover:bg-white/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-indigo-300/40 lg:hidden" @click="closeSidebar(true)" aria-label="{{ __('app.nav.close_menu') }}">×</button>
    </div>
    @php($sections = [
        __('app.nav.documents') => [[__('app.nav.sales_invoices'), 'sell-invoices.index', 'o-document-text'], [__('app.nav.proforma'), 'proforma.index', 'o-clipboard-document'], [__('app.nav.credit_notes'), 'credit-notes.index', 'o-receipt-refund'], [__('app.nav.purchase_invoices'), 'purchase-invoices.index', 'o-document-text'], [__('app.nav.self_invoices'), 'self-invoices.index', 'o-receipt-percent']],
        __('app.nav.tax') => [
            [__('app.nav.f24_payments'), 'f24.index', 'o-banknotes'],
            [__('app.nav.receipts'), 'receipts.index', 'o-calculator'],
        ],
        __('app.nav.data') => [[__('app.nav.customers_and_suppliers'), 'contacts.index', 'o-users'], [__('app.nav.imports'), 'imports.index', 'o-arrow-up-tray']],
        __('app.nav.settings') => [[__('app.nav.company_details'), 'settings.company', 'o-building-office'], [__('app.nav.invoice_settings'), 'settings.invoice', 'o-document-text'], [__('app.nav.numbering'), 'sequences.index', 'o-list-bullet'], [__('app.nav.electronic_invoicing'), 'settings.openapi', 'o-paper-airplane'], [__('app.nav.mcp_connections'), 'settings.mcp', 'o-cpu-chip'], [__('app.nav.api_keys'), 'settings.api-keys', 'o-key'], [__('app.nav.email_templates'), 'settings.email', 'o-envelope'], [__('app.nav.backups'), 'settings.services', 'o-puzzle-piece'], [__('app.nav.diagnostics'), 'settings.advanced', 'o-adjustments-horizontal']],
    ])
    <nav class="flex-1 overflow-y-auto px-4 py-5">
        <x-app-link :href="route('dashboard')" :aria-current="request()->routeIs('dashboard') ? 'page' : null" @click="if (!isDesktop) closeSidebar()" class="mb-5 flex min-h-11 items-center gap-3 rounded-lg px-3 py-2 text-sm font-semibold {{ request()->routeIs('dashboard') ? 'bg-white/12 text-sidebar-text ring-1 ring-white/10' : 'text-sidebar-muted hover:bg-white/8 hover:text-sidebar-text' }}"><x-icon name="o-home" class="size-5 shrink-0" /><span>{{ __('app.nav.overview') }}</span></x-app-link>
        @foreach ($sections as $label => $items)
            <p @class([
                'mt-5 border-t border-white/10 px-3 pb-2 pt-5 text-[0.6875rem] font-semibold uppercase tracking-[0.12em] text-sidebar-muted' => $label === __('app.nav.settings'),
                'px-3 pb-2 pt-5 text-[0.6875rem] font-semibold uppercase tracking-[0.12em] text-sidebar-muted' => $label !== __('app.nav.settings'),
            ])>{{ $label }}</p>
            @foreach ($items as [$item, $route, $icon])
                @php($active = match ($route) {
                    'f24.index' => request()->routeIs('f24.*'),
                    'receipts.index' => request()->routeIs('receipts.*'),
                    default => request()->routeIs($route),
                })
                <x-app-link :href="route($route)" :aria-current="$active ? 'page' : null" @click="if (!isDesktop) closeSidebar()" class="flex min-h-11 items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ $active ? 'bg-white/12 text-sidebar-text ring-1 ring-white/10' : 'text-sidebar-muted hover:bg-white/8 hover:text-sidebar-text' }}"><x-icon :name="$icon" class="size-5 shrink-0" /><span>{{ $item }}</span></x-app-link>
            @endforeach
        @endforeach
    </nav>
    <div class="shrink-0 border-t border-white/10 px-6 py-3">
        <p class="text-[0.6875rem] leading-5 text-sidebar-muted">
            {{ __('app.nav.product_of_prefix') }}
            <x-app-link
                :href="__('app.nav.product_url')"
                external
                target="_blank"
                rel="noopener noreferrer"
                class="font-medium text-sidebar-muted underline decoration-white/20 underline-offset-2 transition hover:text-sidebar-text hover:decoration-white/40 focus:outline-none focus:ring-2 focus:ring-indigo-300/40"
            >{{ __('app.nav.product_brand') }}</x-app-link>
            <span class="mx-1.5 text-white/25" aria-hidden="true">·</span>
            <span>v{{ config('app.version') }}</span>
        </p>
    </div>
</aside>
