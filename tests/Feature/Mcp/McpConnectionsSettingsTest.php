<?php

use App\Enums\ApiAbility;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Passport\Client;
use Livewire\Livewire;

it('lists and revokes mcp oauth tokens from settings', function () {
    $user = User::factory()->create();
    $client = Client::factory()->asPublic()->create([
        'name' => 'Claude Desktop',
        'redirect_uris' => ['http://127.0.0.1/callback'],
    ]);

    $token = $user->tokens()->create([
        'id' => Str::random(40),
        'client_id' => $client->id,
        'name' => 'Claude Desktop',
        'scopes' => [
            'mcp:use',
            ApiAbility::ContactsRead->value,
            ApiAbility::SelfInvoicesWrite->value,
        ],
        'revoked' => false,
        'expires_at' => now()->addDay(),
    ]);

    Livewire::actingAs($user)
        ->test('pages::settings.mcp')
        ->assertSee('Claude Desktop')
        ->assertSee(ApiAbility::ContactsRead->value)
        ->assertSee(ApiAbility::SelfInvoicesWrite->value)
        ->assertDontSee('Nessun tool (ri-autorizza)')
        ->call('revoke', $token->id)
        ->assertSee('Nessuna connessione MCP attiva');

    expect($token->fresh()->revoked)->toBeTrue();
});

it('warns when an mcp token has no domain abilities', function () {
    $user = User::factory()->create();
    $client = Client::factory()->asPublic()->create([
        'name' => 'Legacy Client',
        'redirect_uris' => ['http://127.0.0.1/callback'],
    ]);

    $user->tokens()->create([
        'id' => Str::random(40),
        'client_id' => $client->id,
        'name' => 'Legacy Client',
        'scopes' => ['mcp:use'],
        'revoked' => false,
        'expires_at' => now()->addDay(),
    ]);

    Livewire::actingAs($user)
        ->test('pages::settings.mcp')
        ->assertSee('Legacy Client')
        ->assertSee('Nessun tool (ri-autorizza)');
});
