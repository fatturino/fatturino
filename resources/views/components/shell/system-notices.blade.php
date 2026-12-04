@props([
    'notices' => [],
])

@if ($notices !== [])
    <div class="mx-auto w-full max-w-[96rem] space-y-3 px-4 pt-4 sm:px-6 lg:px-8" role="region" aria-label="{{ __('app.system_notices.region_label') }}">
        @foreach ($notices as $notice)
            <x-alert
                :variant="$notice['level'] ?? 'info'"
                :title="$notice['title'] ?? null"
                :dismissible="(bool) ($notice['dismissible'] ?? false)"
                wire:key="system-notice-{{ $notice['id'] ?? $loop->index }}"
            >
                <p>{{ $notice['body'] ?? '' }}</p>
                @if (! empty($notice['action_url']) && ! empty($notice['action_label']))
                    <p class="mt-2">
                        <x-app-link
                            :href="$notice['action_url']"
                            class="font-semibold underline decoration-current/40 underline-offset-2 hover:decoration-current"
                            :external="true"
                        >{{ $notice['action_label'] }}</x-app-link>
                    </p>
                @endif
            </x-alert>
        @endforeach
    </div>
@endif
