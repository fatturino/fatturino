<?php

use App\Enums\ApiAbility;
use App\Models\User;
use Laravel\Mcp\Server\Registrar as McpRegistrar;
use Laravel\Passport\Client;
use Laravel\Passport\Token;

it('rejects unauthenticated mcp http requests', function () {
    $response = $this->postJson('/mcp', [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'tools/list',
        'params' => (object) [],
    ], [
        'Accept' => 'application/json, text/event-stream',
        'Content-Type' => 'application/json',
        'MCP-Protocol-Version' => '2025-11-25',
    ]);

    $response->assertUnauthorized();
});

it('shows the oauth consent page with ability switches for a logged-in user', function () {
    $user = User::factory()->create();
    $client = Client::factory()->asPublic()->create([
        'name' => 'Cursor Agent Demo',
        'redirect_uris' => ['http://127.0.0.1/callback'],
        'grant_types' => ['authorization_code', 'refresh_token'],
    ]);

    $codeVerifier = str_repeat('a', 64);
    $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

    $response = $this->actingAs($user)->get(route('passport.authorizations.authorize', [
        'client_id' => $client->id,
        'redirect_uri' => 'http://127.0.0.1/callback',
        'response_type' => 'code',
        'scope' => 'mcp:use',
        'state' => 'xyz',
        'code_challenge' => $codeChallenge,
        'code_challenge_method' => 'S256',
    ]));

    $response->assertOk();
    $response->assertSee('Cursor Agent Demo');
    $response->assertSee('Chi chiede l’accesso');
    $response->assertSee($user->email);
    $response->assertSee('Tool disponibili');
    $response->assertSee(ApiAbility::ContactsRead->value);
    $response->assertSee(ApiAbility::SelfInvoicesWrite->value);
    $response->assertSee('Approva');
    $response->assertSee('Rifiuta');
});

it('approves mcp oauth with selected domain abilities on the access token', function () {
    $user = User::factory()->create();
    $client = Client::factory()->asPublic()->create([
        'name' => 'Ability Picker Client',
        'redirect_uris' => ['http://127.0.0.1/callback'],
        'grant_types' => ['authorization_code', 'refresh_token'],
    ]);

    $codeVerifier = str_repeat('b', 64);
    $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

    $this->actingAs($user)->get(route('passport.authorizations.authorize', [
        'client_id' => $client->id,
        'redirect_uri' => 'http://127.0.0.1/callback',
        'response_type' => 'code',
        'scope' => 'mcp:use',
        'state' => 'ability-state',
        'code_challenge' => $codeChallenge,
        'code_challenge_method' => 'S256',
    ]))->assertOk();

    $authToken = session('authToken');
    expect($authToken)->not->toBeNull();

    $approve = $this->actingAs($user)->post(route('passport.authorizations.approve'), [
        'auth_token' => $authToken,
        'client_id' => $client->id,
        'scopes' => [
            ApiAbility::ContactsRead->value,
            ApiAbility::SelfInvoicesRead->value,
        ],
    ]);

    $approve->assertRedirect();
    $location = $approve->headers->get('Location');
    expect($location)->toContain('code=');

    parse_str(parse_url($location, PHP_URL_QUERY) ?: '', $query);
    $code = $query['code'] ?? null;
    expect($code)->not->toBeNull();

    $tokenResponse = $this->post('/oauth/token', [
        'grant_type' => 'authorization_code',
        'client_id' => $client->id,
        'redirect_uri' => 'http://127.0.0.1/callback',
        'code_verifier' => $codeVerifier,
        'code' => $code,
    ]);

    $tokenResponse->assertOk();
    $accessToken = $tokenResponse->json('access_token');
    expect($accessToken)->not->toBeEmpty();

    $token = Token::query()->where('user_id', $user->id)->where('revoked', false)->latest('created_at')->first();
    expect($token)->not->toBeNull()
        ->and($token->scopes)->toContain(McpRegistrar::OAUTH_SCOPE)
        ->and($token->scopes)->toContain(ApiAbility::ContactsRead->value)
        ->and($token->scopes)->toContain(ApiAbility::SelfInvoicesRead->value)
        ->and($token->scopes)->not->toContain(ApiAbility::ContactsWrite->value);
});

it('rejects mcp oauth approve without selected abilities', function () {
    $user = User::factory()->create();
    $client = Client::factory()->asPublic()->create([
        'name' => 'Empty Scopes Client',
        'redirect_uris' => ['http://127.0.0.1/callback'],
        'grant_types' => ['authorization_code', 'refresh_token'],
    ]);

    $codeVerifier = str_repeat('c', 64);
    $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

    $this->actingAs($user)->get(route('passport.authorizations.authorize', [
        'client_id' => $client->id,
        'redirect_uri' => 'http://127.0.0.1/callback',
        'response_type' => 'code',
        'scope' => 'mcp:use',
        'state' => 'empty',
        'code_challenge' => $codeChallenge,
        'code_challenge_method' => 'S256',
    ]))->assertOk();

    $this->actingAs($user)->from(route('passport.authorizations.authorize'))
        ->post(route('passport.authorizations.approve'), [
            'auth_token' => session('authToken'),
            'client_id' => $client->id,
            'scopes' => [],
        ])
        ->assertSessionHasErrors('scopes');
});

it('lists only tools allowed by token abilities over http', function () {
    $user = User::factory()->create();
    mcpActingAs($user, [ApiAbility::ContactsRead]);

    $response = $this->postJson('/mcp', [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'tools/list',
        'params' => (object) [],
    ], [
        'Accept' => 'application/json, text/event-stream',
        'Content-Type' => 'application/json',
        'MCP-Protocol-Version' => '2025-11-25',
    ]);

    $response->assertOk();
    $payload = $response->json();
    $names = collect($payload['result']['tools'] ?? [])->pluck('name')->all();

    expect($names)->toContain('search-contacts-tool')
        ->and($names)->not->toContain('create-contact-tool')
        ->and($names)->not->toContain('create-self-invoice-tool');
});

it('exposes oauth protected resource metadata for mcp discovery', function () {
    $response = $this->getJson('/.well-known/oauth-protected-resource');

    $response->assertOk();
    $response->assertJsonStructure([
        'resource',
        'authorization_servers',
        'scopes_supported',
    ]);
    expect($response->json('scopes_supported'))->toContain('mcp:use');
});
