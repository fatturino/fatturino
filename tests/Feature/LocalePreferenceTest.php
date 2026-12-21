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

it('persists the German preferred locale for the authenticated user', function () {
    $user = User::factory()->create(['preferred_locale' => 'it']);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('locale.update'), ['locale' => 'de'])
        ->assertRedirect(route('dashboard'));

    expect($user->fresh()->preferred_locale)->toBe('de');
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

it('applies German chrome when the preferred locale is de', function () {
    $user = User::factory()->create(['preferred_locale' => 'de']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Heute')
        ->assertSee('Finanzübersicht')
        ->assertSee('Braucht Aufmerksamkeit')
        ->assertDontSee('Panoramica finanziaria')
        ->assertDontSee('Financial overview');

    expect(app()->getLocale())->toBe('de');
});

it('requires authentication to update the locale', function () {
    $this->post(route('locale.update'), ['locale' => 'en'])
        ->assertRedirect(route('login'));
});
