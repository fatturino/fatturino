<?php

use App\Enums\ApiAbility;
use App\Traits\Toast;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::app')] class extends Component {
    use Toast;

    public string $name = '';

    public string $expires_at = '';

    /** @var array<string, bool> keyed by ApiAbility case name */
    public array $abilityToggles = [];

    public bool $allAbilitiesEnabled = false;

    public bool $abilitiesModalOpen = false;

    public ?string $plainTextToken = null;

    public function mount(): void
    {
        $this->resetAbilityToggles();
    }

    public function updatedAllAbilitiesEnabled(bool $enabled): void
    {
        foreach (ApiAbility::cases() as $ability) {
            $this->abilityToggles[$ability->name] = $enabled;
        }
    }

    public function updatedAbilityToggles(): void
    {
        $this->syncAllAbilitiesEnabled();
    }

    public function create(): void
    {
        $abilities = $this->selectedAbilities();
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);
        if ($abilities === []) {
            $this->addError('abilities', __('validation.required', ['attribute' => __('app.api_keys.fields.abilities')]));

            return;
        }
        foreach ($abilities as $ability) {
            if (! in_array($ability, ApiAbility::values(), true)) {
                $this->addError('abilities', __('validation.in', ['attribute' => __('app.api_keys.fields.abilities')]));

                return;
            }
        }
        $user = Auth::user();
        if ($user === null) {
            $this->error(__('app.api_keys.errors.unauthenticated'));

            return;
        }
        $expiresAt = filled($validated['expires_at'] ?? null)
            ? Carbon::parse($validated['expires_at'])->endOfDay()
            : null;
        $newToken = $user->createApiToken(
            $validated['name'],
            $abilities,
            $expiresAt,
        );
        $this->plainTextToken = $newToken->plainTextToken;
        $this->reset(['name', 'expires_at']);
        $this->resetAbilityToggles();
        $this->abilitiesModalOpen = false;
        $this->success(__('app.api_keys.created'));
    }

    public function closeAbilitiesModal(): void
    {
        $this->abilitiesModalOpen = false;
    }

    /**
     * @return list<string>
     */
    public function selectedAbilities(): array
    {
        return collect(ApiAbility::cases())
            ->filter(fn (ApiAbility $ability): bool => (bool) ($this->abilityToggles[$ability->name] ?? false))
            ->map(fn (ApiAbility $ability): string => $ability->value)
            ->values()
            ->all();
    }

    private function resetAbilityToggles(): void
    {
        $this->abilityToggles = collect(ApiAbility::cases())
            ->mapWithKeys(fn (ApiAbility $ability): array => [$ability->name => false])
            ->all();
        $this->allAbilitiesEnabled = false;
    }

    private function syncAllAbilitiesEnabled(): void
    {
        $this->allAbilitiesEnabled = collect(ApiAbility::cases())
            ->every(fn (ApiAbility $ability): bool => (bool) ($this->abilityToggles[$ability->name] ?? false));
    }

    public function dismissPlainTextToken(): void
    {
        $this->plainTextToken = null;
    }

    public function revoke(string $tokenId): void
    {
        $token = Auth::user()?->apiTokens()->whereKey($tokenId)->first();
        if ($token === null) {
            $this->error(__('app.api_keys.errors.not_found'));

            return;
        }
        $token->delete();
        $this->success(__('app.api_keys.revoked'));
    }

    public function render()
    {
        $tokens = Auth::user()
            ?->apiTokens()
            ->latest('created_at')
            ->get() ?? collect();

        return view('pages::settings.api-keys', [
            'tokens' => $tokens,
            'abilityOptions' => ApiAbility::cases(),
        ]);
    }
};
?>
<x-slot:header>
    <div>
        <p class="text-xs font-bold uppercase tracking-[.12em] text-content-muted">{{ __('app.api_keys.eyebrow') }}</p>
        <h1 class="text-lg font-bold text-content">{{ __('app.api_keys.title') }}</h1>
    </div>
</x-slot:header>

<section class="space-y-6">
    <x-settings.panel :title="__('app.api_keys.how_title')" :subtitle="__('app.api_keys.how_subtitle')">
        <p class="text-sm leading-6 text-content-muted">
            {{ __('app.api_keys.how_body') }}
        </p>
        <p class="mt-3 font-mono text-sm text-content break-all">Authorization: Bearer &lt;token&gt;</p>
        <p class="mt-2 font-mono text-sm text-content break-all">{{ url('/api/v1') }}</p>
    </x-settings.panel>

    @if ($plainTextToken)
        <x-settings.panel :title="__('app.api_keys.secret_title')" :subtitle="__('app.api_keys.secret_subtitle')">
            <p class="font-mono text-sm text-content break-all select-all">{{ $plainTextToken }}</p>
            <div class="mt-4">
                <x-button :label="__('app.api_keys.secret_dismiss')" wire:click="dismissPlainTextToken" variant="secondary" size="sm" />
            </div>
        </x-settings.panel>
    @endif

    <x-settings.panel :title="__('app.api_keys.create_title')" :subtitle="__('app.api_keys.create_subtitle')">
        <form wire:submit="create" class="space-y-4">
            <x-settings.input wire:model="name" :label="__('app.api_keys.fields.name')" />
            <x-settings.input wire:model="expires_at" type="date" :label="__('app.api_keys.fields.expires_at')" />
            <div>
                <p class="text-sm font-medium text-content">{{ __('app.api_keys.fields.abilities') }}</p>
                <p class="mt-1 text-xs text-content-muted">{{ __('app.api_keys.fields.abilities_hint') }}</p>
                <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-content">
                        @php
                            $selected = collect($abilityOptions)
                                ->filter(fn ($ability) => $abilityToggles[$ability->name] ?? false);
                        @endphp
                        @if ($selected->isEmpty())
                            <span class="text-content-muted">{{ __('app.api_keys.abilities_none') }}</span>
                        @else
                            {{ $selected->map(fn ($ability) => $ability->value)->implode(', ') }}
                        @endif
                    </p>
                    <x-button
                        type="button"
                        :label="__('app.api_keys.abilities_choose')"
                        variant="secondary"
                        size="sm"
                        wire:click="$set('abilitiesModalOpen', true)"
                    />
                </div>
                @error('abilities')
                    <span class="mt-1 block text-xs text-danger">{{ $message }}</span>
                @enderror
            </div>
            <x-button type="submit" :label="__('app.api_keys.create_button')" />
        </form>
    </x-settings.panel>

    <x-modal wire:model="abilitiesModalOpen" :title="__('app.api_keys.abilities_modal_title')">
        <p class="mb-4 text-sm text-content-muted">{{ __('app.api_keys.abilities_modal_subtitle') }}</p>
        <div class="mb-4 border-b border-border pb-4">
            <x-toggle
                wire:model.live="allAbilitiesEnabled"
                :label="__('app.api_keys.abilities_all')"
                :hint="__('app.api_keys.abilities_all_hint')"
            />
        </div>
        <div class="max-h-[60vh] space-y-3 overflow-y-auto pr-1">
            @foreach ($abilityOptions as $ability)
                <div wire:key="ability-toggle-{{ $ability->name }}">
                    <x-toggle
                        wire:model.live="abilityToggles.{{ $ability->name }}"
                        :label="$ability->label()"
                        :hint="$ability->value"
                    />
                </div>
            @endforeach
        </div>
        <x-slot:actions>
            <x-button
                type="button"
                :label="__('app.api_keys.abilities_modal_done')"
                wire:click="closeAbilitiesModal"
            />
        </x-slot:actions>
    </x-modal>

    <x-settings.panel flush>
        <div class="border-b border-border-light p-5">
            <h2 class="text-base font-bold text-content">{{ __('app.api_keys.list_title') }}</h2>
            <p class="mt-1 text-sm text-content-muted">{{ __('app.api_keys.list_subtitle') }}</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="border-b border-border bg-surface-muted text-content-muted">
                    <tr>
                        <th class="px-4 py-3 text-xs font-medium">{{ __('app.api_keys.columns.name') }}</th>
                        <th class="px-4 py-3 text-xs font-medium">{{ __('app.api_keys.columns.abilities') }}</th>
                        <th class="px-4 py-3 text-xs font-medium">{{ __('app.api_keys.columns.created') }}</th>
                        <th class="px-4 py-3 text-xs font-medium">{{ __('app.api_keys.columns.expires') }}</th>
                        <th class="px-4 py-3 text-xs font-medium">{{ __('app.api_keys.columns.last_used') }}</th>
                        <th class="px-4 py-3 text-xs font-medium"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($tokens as $token)
                        <tr wire:key="api-token-{{ $token->id }}">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-content">{{ $token->name }}</p>
                                <p class="font-mono text-xs text-content-muted">#{{ $token->id }}</p>
                            </td>
                            <td class="px-4 py-3 text-content-muted">
                                {{ collect($token->abilities ?? [])->implode(', ') ?: '—' }}
                            </td>
                            <td class="px-4 py-3 text-content-muted">
                                {{ optional($token->created_at)->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-4 py-3 text-content-muted">
                                {{ optional($token->expires_at)->format('d/m/Y H:i') ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-content-muted">
                                {{ optional($token->last_used_at)->format('d/m/Y H:i') ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <x-button
                                    :label="__('app.api_keys.revoke')"
                                    wire:click="revoke('{{ $token->id }}')"
                                    wire:confirm="{{ __('app.api_keys.revoke_confirm') }}"
                                    variant="secondary"
                                    size="sm"
                                />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-content-muted">
                                {{ __('app.api_keys.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-settings.panel>
</section>
