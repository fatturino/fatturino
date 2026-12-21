<?php

use App\Traits\Toast;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::app')] class extends Component {
    use Toast;

    public function revoke(string $tokenId): void
    {
        $token = Auth::user()?->tokens()->whereKey($tokenId)->first();
        if ($token === null) {
            $this->error(__('app.settings.mcp.not_found'));

            return;
        }
        $token->revoke();
        $token->refreshToken?->revoke();
        $this->success(__('app.settings.mcp.revoked'));
    }

    public function render()
    {
        $tokens = Auth::user()
            ?->tokens()
            ->with('client')
            ->where('revoked', false)
            ->latest('created_at')
            ->get() ?? collect();

        return view('pages::settings.mcp', [
            'tokens' => $tokens,
            'mcpUrl' => url('/mcp'),
        ]);
    }
};
?>
<x-slot:header>
    <div>
        <p class="text-xs font-bold uppercase tracking-[.12em] text-content-muted">{{ __('app.settings.mcp.page_eyebrow') }}</p>
        <h1 class="text-lg font-bold text-content">{{ __('app.settings.mcp.page_title') }}</h1>
    </div>
</x-slot:header>

<section class="space-y-6">
    <x-settings.panel :title="__('app.settings.mcp.how_title')" :subtitle="__('app.settings.mcp.how_subtitle')">
        <p class="text-sm leading-6 text-content-muted">
            {{ __('app.settings.mcp.how_body') }}
        </p>
        <p class="mt-3 font-mono text-sm text-content break-all">{{ $mcpUrl }}</p>
    </x-settings.panel>

    <x-settings.panel flush>
        <div class="border-b border-border-light p-5">
            <h2 class="text-base font-bold text-content">{{ __('app.settings.mcp.authorized_title') }}</h2>
            <p class="mt-1 text-sm text-content-muted">{{ __('app.settings.mcp.authorized_subtitle') }}</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-border bg-surface-muted text-content-muted">
                    <tr>
                        <th class="px-4 py-3 text-xs font-medium">{{ __('app.settings.mcp.col_client') }}</th>
                        <th class="px-4 py-3 text-xs font-medium">{{ __('app.settings.mcp.col_permissions') }}</th>
                        <th class="px-4 py-3 text-xs font-medium">{{ __('app.settings.mcp.col_created') }}</th>
                        <th class="px-4 py-3 text-xs font-medium">{{ __('app.settings.mcp.col_expires') }}</th>
                        <th class="px-4 py-3 text-xs font-medium"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($tokens as $token)
                        <tr wire:key="mcp-token-{{ $token->id }}">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-content">{{ $token->client?->name ?? $token->name ?? __('app.settings.mcp.default_client') }}</p>
                                <p class="font-mono text-xs text-content-muted">{{ $token->id }}</p>
                            </td>
                            <td class="px-4 py-3 text-content-muted">
                                @php
                                    $scopes = collect($token->scopes ?? []);
                                    $abilities = $scopes
                                        ->reject(fn ($scope) => $scope === 'mcp:use')
                                        ->values();
                                @endphp
                                @if ($abilities->isEmpty())
                                    <span class="text-danger">{{ __('app.settings.mcp.no_tools') }}</span>
                                @else
                                    {{ $abilities->implode(', ') }}
                                @endif
                            </td>
                            <td class="px-4 py-3 text-content-muted">
                                {{ optional($token->created_at)->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-4 py-3 text-content-muted">
                                {{ optional($token->expires_at)->format('d/m/Y H:i') ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <x-button :label="__('app.settings.mcp.revoke')" wire:click="revoke('{{ $token->id }}')" wire:confirm="{{ __('app.settings.mcp.revoke_confirm') }}" variant="secondary" size="sm" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-sm text-content-muted">
                                {{ __('app.settings.mcp.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-settings.panel>
</section>