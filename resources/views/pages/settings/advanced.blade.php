<?php

use App\Models\EiInboundLog;
use App\Models\EiOutboundLog;
use Illuminate\Support\Facades\Artisan;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::app')] class extends Component {
    public ?string $reconciliationOutput = null;

    public ?string $reconciliationError = null;

    public function reconcileOutboundSends(): void
    {
        $this->reconciliationOutput = null;
        $this->reconciliationError = null;
        try {
            $exitCode = Artisan::call('openapi:reconcile', [
                '--recover-sends-only' => true,
                '--details' => true,
            ]);
            $this->reconciliationOutput = trim(Artisan::output()) ?: __('app.settings.advanced.reconcile_success_empty');
            if ($exitCode !== 0) {
                $this->reconciliationError = __('app.settings.advanced.reconcile_failed');
            }
        } catch (Throwable $exception) {
            report($exception);
            $this->reconciliationError = __('app.settings.advanced.reconcile_error');
        }
    }

    public function render()
    {
        return view('pages::settings.advanced', [
            'inboundLogs' => EiInboundLog::query()->latest()->limit(100)->get(['id', 'event_name', 'source_uuid', 'notification_type', 'processing_status', 'attempts', 'error_message', 'linked_fiscal_document_id', 'processed_at', 'created_at']),
            'outboundLogs' => EiOutboundLog::query()->latest()->limit(100)->get(['id', 'fiscal_document_id', 'source_uuid', 'event_type', 'status', 'message', 'created_at']),
        ]);
    }
};
?>
<x-slot:header>
    <div>
        <p class="text-xs font-bold uppercase tracking-[.12em] text-content-muted">{{ __('app.settings.advanced.page_eyebrow') }}</p>
        <h1 class="text-lg font-bold text-content">{{ __('app.settings.advanced.page_title') }}</h1>
    </div>
</x-slot:header>

<section class="space-y-6">
    <x-settings.panel :title="__('app.settings.advanced.reconcile_title')" :subtitle="__('app.settings.advanced.reconcile_subtitle')" tone="warning">
        <x-button :label="__('app.settings.advanced.reconcile_start')" wire:click="reconcileOutboundSends" size="cta" spinner="reconcileOutboundSends" />
        @if($reconciliationError)
            <x-alert variant="danger" class="mt-4">{{ $reconciliationError }}</x-alert>
        @endif
        @if($reconciliationOutput)
            <pre class="mt-4 max-h-72 overflow-auto rounded-lg bg-surface-muted p-3 text-xs text-content">{{ $reconciliationOutput }}</pre>
        @endif
    </x-settings.panel>

    <x-settings.panel flush>
        <div class="border-b border-border-light p-5">
            <h2 class="text-base font-bold text-content">{{ __('app.settings.advanced.inbound_title') }}</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-border bg-surface-muted text-content-muted">
                    <tr>
                        <th class="px-4 py-3 text-xs font-medium">{{ __('app.settings.advanced.col_event') }}</th>
                        <th class="px-4 py-3 text-xs font-medium">{{ __('app.settings.advanced.col_status') }}</th>
                        <th class="px-4 py-3 text-xs font-medium">{{ __('app.settings.advanced.col_attempts') }}</th>
                        <th class="px-4 py-3 text-xs font-medium">{{ __('app.settings.advanced.col_date') }}</th>
                        <th class="px-4 py-3 text-xs font-medium">{{ __('app.settings.advanced.col_error') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($inboundLogs as $log)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-content">{{ $log->event_name }}</p>
                                <p class="font-mono text-xs text-content-muted">{{ $log->source_uuid }}</p>
                            </td>
                            <td class="px-4 py-3">{{ $log->processing_status }}</td>
                            <td class="px-4 py-3">{{ $log->attempts }}</td>
                            <td class="px-4 py-3">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 text-danger">{{ $log->error_message }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-content-muted">{{ __('app.settings.advanced.no_events') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-settings.panel>

    <x-settings.panel flush>
        <div class="border-b border-border-light p-5">
            <h2 class="text-base font-bold text-content">{{ __('app.settings.advanced.outbound_title') }}</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-border bg-surface-muted text-content-muted">
                    <tr>
                        <th class="px-4 py-3 text-xs font-medium">{{ __('app.settings.advanced.col_event') }}</th>
                        <th class="px-4 py-3 text-xs font-medium">{{ __('app.settings.advanced.col_document') }}</th>
                        <th class="px-4 py-3 text-xs font-medium">{{ __('app.settings.advanced.col_status') }}</th>
                        <th class="px-4 py-3 text-xs font-medium">{{ __('app.settings.advanced.col_date') }}</th>
                        <th class="px-4 py-3 text-xs font-medium">{{ __('app.settings.advanced.col_message') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($outboundLogs as $log)
                        <tr>
                            <td class="px-4 py-3">{{ $log->event_type }}</td>
                            <td class="px-4 py-3">{{ $log->fiscal_document_id }}</td>
                            <td class="px-4 py-3">{{ $log->status }}</td>
                            <td class="px-4 py-3">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3">{{ $log->message }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-content-muted">{{ __('app.settings.advanced.no_events') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-settings.panel>
</section>