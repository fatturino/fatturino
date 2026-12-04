<?php

use App\Contracts\EnvironmentCapabilities;
use App\Models\User;
use App\Services\UnrestrictedCapabilities;
use Livewire\Livewire;

beforeEach(function () {
    config()->set('email.managed_by_env', true);
    app()->instance(EnvironmentCapabilities::class, new UnrestrictedCapabilities);
    $this->actingAs(User::factory()->create());
});

it('shows the platform-managed SMTP notice when email is managed outside Cloud', function () {
    config()->set('cloud.enabled', false);

    Livewire::test('pages::settings.email')
        ->assertOk()
        ->assertSee(__('app.settings.email.smtp_managed_by_env_title'))
        ->assertSee(__('app.settings.email.smtp_managed_by_env_description'))
        ->assertDontSee('variabili d')
        ->assertSee('Mittente');
});

it('hides the managed SMTP provider panel in Cloud', function () {
    config()->set('cloud.enabled', true);

    Livewire::test('pages::settings.email')
        ->assertOk()
        ->assertDontSee(__('app.settings.email.smtp_managed_by_env_title'))
        ->assertDontSee(__('app.settings.email.smtp_managed_by_env_description'))
        ->assertDontSee('Provider invio email')
        ->assertDontSee('variabili d')
        ->assertSee('Mittente');
});
