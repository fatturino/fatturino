<?php

use App\Models\User;

it('persists the preferred locale for the authenticated user', function () {
    $user = User::factory()->create(['preferred_locale' => 'it']);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('locale.update'), ['locale' => 'en'])
        ->assertRedirect(route('dashboard'));

    expect($user->fresh()->preferred_locale)->toBe('en');
});

it('rejects an unsupported locale without changing the preference', function () {
    $user = User::factory()->create(['preferred_locale' => 'it']);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('locale.update'), ['locale' => 'fr'])
        ->assertSessionHasErrors('locale');

    expect($user->fresh()->preferred_locale)->toBe('it');
});

it('applies the preferred locale on authenticated web requests', function () {
    $user = User::factory()->create(['preferred_locale' => 'en']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Today')
        ->assertSee('Financial overview')
        ->assertSee('Needs attention')
        ->assertDontSee('Panoramica finanziaria');

    expect(app()->getLocale())->toBe('en');
});

it('requires authentication to update the locale', function () {
    $this->post(route('locale.update'), ['locale' => 'en'])
        ->assertRedirect(route('login'));
});
