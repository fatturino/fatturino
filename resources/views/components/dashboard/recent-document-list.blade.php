@props(['invoices'])

<article class="dashboard-module p-2">
    <div class="dashboard-module-inner p-5">
    <div class="flex items-start justify-between gap-4"><div><h2 class="font-semibold text-content">{{ __('app.dashboard.recent_title') }}</h2><p class="mt-1 text-sm text-content-muted">{{ __('app.dashboard.recent_subtitle') }}</p></div><x-app-link :href="route('sell-invoices.index')" class="-m-2 inline-flex min-h-11 shrink-0 items-center p-2 text-sm font-semibold text-primary underline-offset-4 hover:underline">{{ __('app.dashboard.view_all') }}</x-app-link></div>
    <div class="mt-5 space-y-2 sm:hidden">
        @forelse($invoices as $invoice)
            <x-app-link :href="route('sell-invoices.edit', $invoice['id'])" class="dashboard-document-card block rounded-lg border border-border-light p-4 transition-colors hover:bg-primary-subtle/45 focus:outline-none focus:ring-2 focus:ring-primary/30">
                <div class="flex items-start justify-between gap-3"><span class="font-semibold text-primary">{{ $invoice['number'] ?? __('app.dashboard.no_number') }}</span><x-badge :value="match($invoice['payment_status']) { 'paid' => __('app.dashboard.payment_badge_paid'), 'overdue' => __('app.dashboard.payment_badge_overdue'), 'partial' => __('app.dashboard.payment_badge_partial'), default => __('app.dashboard.payment_badge_unpaid') }" :variant="match($invoice['payment_status']) { 'paid' => 'success', 'overdue' => 'danger', default => 'warning' }" dot /></div>
                <p class="mt-2 text-sm font-medium leading-5 text-content">{{ $invoice['contact'] ?? __('app.dashboard.contact_unlinked') }}</p>
                <div class="mt-3 flex items-end justify-between gap-3 text-xs text-content-muted"><span>{{ $invoice['date'] }}</span><span class="text-right tabular-nums"><span class="block text-sm font-semibold text-content">{{ '€ '.number_format($invoice['total_net'] / 100, 2, ',', '.') }}</span>{{ __('app.dashboard.vat_amount', ['amount' => '€ '.number_format($invoice['total_vat'] / 100, 2, ',', '.')]) }}</span></div>
            </x-app-link>
        @empty
            <p class="rounded-lg border border-dashed border-border px-3 py-10 text-center text-sm text-content-muted">{{ __('app.dashboard.recent_empty') }}</p>
        @endforelse
    </div>
    <div class="mt-5 hidden overflow-x-auto rounded-lg border border-border-light sm:block">
        <table class="w-full min-w-[40rem] text-left text-sm">
            <thead class="border-b border-border-light bg-surface-muted text-xs text-content-muted"><tr><th scope="col" class="px-3 py-3 font-semibold">{{ __('app.dashboard.col_document') }}</th><th scope="col" class="px-3 py-3 font-semibold">{{ __('app.dashboard.col_customer') }}</th><th scope="col" class="px-3 py-3 font-semibold">{{ __('app.dashboard.col_date') }}</th><th scope="col" class="px-3 py-3 text-right font-semibold">{{ __('app.dashboard.col_net') }}</th><th scope="col" class="px-3 py-3 text-right font-semibold">{{ __('app.dashboard.col_payment_status') }}</th></tr></thead>
            <tbody class="divide-y divide-border-light">
                @forelse($invoices as $invoice)
                    <tr class="transition-colors hover:bg-primary-subtle/45"><td class="px-3 py-2"><x-app-link :href="route('sell-invoices.edit', $invoice['id'])" class="-m-2 inline-flex min-h-11 items-center p-2 font-semibold text-primary underline-offset-4 hover:underline">{{ $invoice['number'] ?? __('app.dashboard.no_number') }}</x-app-link></td><td class="px-3 py-3 text-content">{{ $invoice['contact'] ?? __('app.dashboard.contact_unlinked') }}</td><td class="px-3 py-3 text-content-muted">{{ $invoice['date'] }}</td><td class="px-3 py-3 text-right tabular-nums"><p class="font-semibold text-content">{{ '€ '.number_format($invoice['total_net'] / 100, 2, ',', '.') }}</p><p class="mt-0.5 text-xs text-content-muted">{{ __('app.dashboard.vat_amount', ['amount' => '€ '.number_format($invoice['total_vat'] / 100, 2, ',', '.')]) }}</p></td><td class="px-3 py-3 text-right whitespace-nowrap"><x-badge :value="match($invoice['payment_status']) { 'paid' => __('app.dashboard.payment_badge_paid'), 'overdue' => __('app.dashboard.payment_badge_overdue'), 'partial' => __('app.dashboard.payment_badge_partial'), default => __('app.dashboard.payment_badge_unpaid') }" :variant="match($invoice['payment_status']) { 'paid' => 'success', 'overdue' => 'danger', default => 'warning' }" dot /></td></tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-10 text-center text-sm text-content-muted">{{ __('app.dashboard.recent_empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    </div>
</article>
