@props(['items', 'firstDueDate' => null, 'urgencyCount' => null])

<article class="dashboard-module p-2">
    <div class="dashboard-module-inner p-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <h2 class="font-semibold text-content">{{ __('app.dashboard.attention_title') }}</h2>
                <p class="mt-1 max-w-2xl text-sm leading-6 text-content-muted">{{ __('app.dashboard.attention_subtitle') }}</p>
            </div>
            <x-badge :value="trans_choice('app.dashboard.urgency_badge', $urgencyCount ?? count($items), ['count' => $urgencyCount ?? count($items)])" variant="primary" />
        </div>

        <div class="dashboard-attention-list mt-5">
            @foreach($items as $item)
                @if(in_array($item['type'] ?? null, ['proforma_issuance', 'f24_deadline'], true))
                    <div @class([
                        'dashboard-attention-row dashboard-attention-priority -mx-2 gap-3 rounded-lg px-3 py-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:px-2',
                        'bg-danger-bg/60 ring-1 ring-danger/20' => $item['tone'] === 'danger',
                        'bg-warning-bg/80 ring-1 ring-warning/25' => $item['tone'] === 'warning',
                    ])>
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-content">{{ $item['title'] }}</p>
                            <p class="mt-1 text-xs leading-5 text-content-muted">{{ $item['detail'] }}</p>
                            @if(($item['meta'] ?? null) !== null)
                                <p @class(['mt-2 text-xs font-medium leading-5', 'text-danger' => $item['tone'] === 'danger', 'text-warning' => $item['tone'] === 'warning', 'text-content-muted' => ! in_array($item['tone'], ['danger', 'warning'], true)])>{{ $item['meta'] }}</p>
                            @endif
                            @if(($item['amount'] ?? null) !== null)
                                <p class="mt-1 text-sm font-semibold tabular-nums text-content">{{ $item['amount'] }}</p>
                            @endif
                        </div>
                        <div class="dashboard-attention-action min-w-0 sm:text-right">
                            <span @class(['block text-sm font-semibold', 'tabular-nums' => ($item['type'] ?? null) !== 'f24_deadline', 'text-danger' => $item['tone'] === 'danger', 'text-warning' => $item['tone'] === 'warning', 'text-content' => ! in_array($item['tone'], ['danger', 'warning'], true)])>{{ $item['value'] }}</span>
                            @if($item['convert_action'] ?? null)
                                <form method="POST" action="{{ $item['convert_action'] }}" class="mt-3 sm:mt-2">
                                    @csrf
                                    <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-primary px-4 text-sm font-semibold text-white transition-colors hover:bg-primary-hover sm:min-h-9 sm:w-auto sm:px-3 sm:text-xs">{{ $item['action'] }}</button>
                                </form>
                            @else
                                <x-app-link :href="$item['href']" class="mt-3 inline-flex min-h-11 w-full items-center justify-center rounded-md px-4 text-sm font-semibold text-primary underline-offset-4 hover:bg-primary-subtle hover:underline sm:mt-2 sm:min-h-9 sm:w-auto sm:px-3 sm:text-xs">{{ $item['action'] }}</x-app-link>
                            @endif
                        </div>
                    </div>
                @else
                    <x-app-link :href="$item['href']" @class([
                        'dashboard-list-link dashboard-attention-row dashboard-attention-secondary -mx-2 gap-3 rounded-lg border px-3 py-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:px-2',
                        'border-danger/30 bg-danger-bg/40' => $item['tone'] === 'danger',
                        'border-warning/30 bg-warning-bg/50' => $item['tone'] === 'warning',
                        'border-border-light' => ! in_array($item['tone'], ['danger', 'warning'], true),
                    ])>
                        <span class="min-w-0">
                            <span class="block text-sm font-medium text-content">{{ $item['title'] }}</span>
                            <span class="mt-1 block text-xs leading-5 text-content-muted">{{ $item['detail'] }}</span>
                        </span>
                        <span class="dashboard-attention-action min-w-0 sm:text-right">
                            <span @class(['block text-sm font-semibold tabular-nums', 'text-danger' => $item['tone'] === 'danger', 'text-warning' => $item['tone'] === 'warning', 'text-content' => ! in_array($item['tone'], ['danger', 'warning'], true)])>{{ $item['value'] }}</span>
                            <span class="mt-1 block text-xs font-medium text-primary">{{ $item['action'] }}</span>
                        </span>
                    </x-app-link>
                @endif
            @endforeach

            @if($items === [] && ! ($firstDueDate['is_urgent'] ?? false))
                <div class="py-6 text-center">
                    <p class="font-semibold text-content">{{ __('app.dashboard.attention_empty_title') }}</p>
                    <p class="mx-auto mt-1 max-w-sm text-sm leading-6 text-content-muted">
                        {{ $firstDueDate ? __('app.dashboard.attention_empty_with_due') : __('app.dashboard.attention_empty_body') }}
                    </p>
                </div>
            @endif

            @if($firstDueDate)
                <div class="pt-1">
                    <p class="mb-2 text-xs font-semibold text-content-secondary">{{ $firstDueDate['is_urgent'] ? __('app.dashboard.urgent_due') : __('app.dashboard.next_due') }}</p>
                    <x-dashboard.due-date-row :invoice="$firstDueDate" />
                </div>
            @endif
        </div>
    </div>
</article>
