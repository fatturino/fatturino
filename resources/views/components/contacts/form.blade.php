@props(['submitLabel'])

<section class="mx-auto max-w-4xl pb-24">
    <form wire:submit="save" class="space-y-6">
        <article class="rounded-xl border border-border bg-white p-5 sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-content">{{ __('app.contacts.form.identity_title') }}</h2>
                <p class="mt-1 text-sm text-content-muted">{{ __('app.contacts.form.identity_subtitle') }}</p>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <x-settings.input wire:model="name" :label="__('app.contacts.form.name_label')" />
                <x-select :label="__('app.contacts.country').' *'" wire:model.live="country" :options="$this->countries()" />
                <x-settings.input wire:model="vat_number" :label="__('app.contacts.vat_number')" />
                <x-settings.input wire:model="tax_code" :label="__('app.contacts.tax_code')" />
            </div>
        </article>

        <article class="rounded-xl border border-border bg-white p-5 sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-content">{{ __('app.contacts.form.fe_title') }}</h2>
                <p class="mt-1 text-sm text-content-muted">{{ __('app.contacts.form.fe_subtitle') }}</p>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <x-settings.input wire:model="email" type="email" :label="__('app.contacts.email')" />
                <x-settings.input wire:model="pec" type="email" :label="__('app.contacts.pec')" />
                <div class="sm:col-span-2">
                    <x-settings.input wire:model="sdi_code" :label="__('app.contacts.sdi_code')" maxlength="7" />
                    <p class="mt-1.5 text-xs text-content-muted">{{ __('app.contacts.form.sdi_hint') }}</p>
                </div>
            </div>
        </article>

        <article class="rounded-xl border border-border bg-white p-5 sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-content">{{ __('app.contacts.form.address_title') }}</h2>
                <p class="mt-1 text-sm text-content-muted">{{ __('app.contacts.form.address_subtitle') }}</p>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2"><x-settings.input wire:model="address" :label="__('app.contacts.address')" /></div>
                <x-settings.input wire:model="postal_code" :label="__('app.contacts.postal_code')" />
                <x-settings.input wire:model="city" :label="__('app.contacts.city')" />
                <x-settings.input wire:model="province" :label="__('app.contacts.province')" maxlength="2" />
            </div>
        </article>

        <div class="hidden items-center justify-end gap-3 sm:flex">
            <x-app-link :href="route('contacts.index')" class="inline-flex h-11 items-center justify-center rounded-lg border border-border bg-white px-4 text-sm font-medium text-content transition hover:border-border-strong hover:bg-surface-muted focus:outline-none focus:ring-2 focus:ring-primary/20">{{ __('app.common.cancel') }}</x-app-link>
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-medium text-white transition hover:bg-primary-hover focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:cursor-not-allowed disabled:opacity-50"><span wire:loading.remove wire:target="save">{{ $submitLabel }}</span><span wire:loading wire:target="save" class="inline-flex items-center gap-2"><x-icon name="o-arrow-path" class="size-4 animate-spin" />{{ __('app.documents.action_center.saving') }}</span></button>
        </div>

        <div class="fixed inset-x-0 bottom-0 z-20 border-t border-border bg-white/95 p-3 backdrop-blur sm:hidden">
            <div class="mx-auto flex max-w-4xl items-center justify-end gap-3">
                <x-app-link :href="route('contacts.index')" class="inline-flex h-11 items-center justify-center rounded-lg border border-border bg-white px-4 text-sm font-medium text-content transition hover:border-border-strong hover:bg-surface-muted focus:outline-none focus:ring-2 focus:ring-primary/20">{{ __('app.common.cancel') }}</x-app-link>
                <button type="submit" wire:loading.attr="disabled" wire:target="save" class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-medium text-white transition hover:bg-primary-hover focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:cursor-not-allowed disabled:opacity-50"><span wire:loading.remove wire:target="save">{{ $submitLabel }}</span><span wire:loading wire:target="save" class="inline-flex items-center gap-2"><x-icon name="o-arrow-path" class="size-4 animate-spin" />{{ __('app.documents.action_center.saving') }}</span></button>
            </div>
        </div>
    </form>
</section>