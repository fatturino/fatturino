<?php

use App\Enums\ApiAbility;
use App\Models\User;
use Livewire\Livewire;

it('lists creates and revokes api keys from settings', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::settings.api-keys')
        ->assertSee(__('app.api_keys.empty'))
        ->set('name', 'ERP sync')
        ->set('abilityToggles.'.ApiAbility::AtecoRead->name, true)
        ->set('expires_at', now()->addMonth()->toDateString())
        ->call('create')
        ->assertSet('plainTextToken', fn (?string $token) => filled($token))
        ->assertSee('ERP sync')
        ->assertSee(ApiAbility::AtecoRead->value)
        ->assertDontSee(__('app.api_keys.empty'));

    $tokenId = $user->apiTokens()->firstOrFail()->id;

    Livewire::actingAs($user)
        ->test('pages::settings.api-keys')
        ->call('revoke', (string) $tokenId)
        ->assertSee(__('app.api_keys.empty'));

    expect($user->apiTokens()->count())->toBe(0);
});

it('requires at least one ability when creating an api key', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::settings.api-keys')
        ->set('name', 'No scope')
        ->set('abilityToggles.'.ApiAbility::AtecoRead->name, false)
        ->set('abilityToggles.'.ApiAbility::SalesInvoicesWrite->name, false)
        ->call('create')
        ->assertHasErrors(['abilities']);

    expect($user->apiTokens()->count())->toBe(0);
});

it('opens the abilities modal and keeps selected toggles', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::settings.api-keys')
        ->assertSet('abilitiesModalOpen', false)
        ->set('abilitiesModalOpen', true)
        ->assertSet('abilitiesModalOpen', true)
        ->assertSee(__('app.api_keys.abilities_modal_title'))
        ->set('abilityToggles.'.ApiAbility::SalesInvoicesWrite->name, true)
        ->call('closeAbilitiesModal')
        ->assertSet('abilitiesModalOpen', false)
        ->assertSet('abilityToggles.'.ApiAbility::SalesInvoicesWrite->name, true)
        ->assertSee(ApiAbility::SalesInvoicesWrite->value);
});

it('enables and disables every ability with the master toggle', function () {
    $user = User::factory()->create();

    $component = Livewire::actingAs($user)
        ->test('pages::settings.api-keys')
        ->set('allAbilitiesEnabled', true)
        ->assertSet('allAbilitiesEnabled', true);

    foreach (ApiAbility::cases() as $ability) {
        $component->assertSet('abilityToggles.'.$ability->name, true);
    }

    $component->set('allAbilitiesEnabled', false)->assertSet('allAbilitiesEnabled', false);

    foreach (ApiAbility::cases() as $ability) {
        $component->assertSet('abilityToggles.'.$ability->name, false);
    }

    $component
        ->set('abilityToggles.'.ApiAbility::AtecoRead->name, true)
        ->set('abilityToggles.'.ApiAbility::SalesInvoicesWrite->name, true)
        ->assertSet('allAbilitiesEnabled', true)
        ->set('abilityToggles.'.ApiAbility::AtecoRead->name, false)
        ->assertSet('allAbilitiesEnabled', false);
});
