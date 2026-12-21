<?php

use App\Enums\ApiAbility;
use App\Models\Contact;
use App\Models\Sequence;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

it('authenticates ateco search with a bearer api key that has ateco:read', function () {
    $user = User::factory()->create();
    $token = $user->createApiToken('integration', [ApiAbility::AtecoRead->value]);

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/ateco/search?q=62')
        ->assertOk();
});

it('rejects ateco search when the api key lacks ateco:read', function () {
    $user = User::factory()->create();
    $token = $user->createApiToken('sales-only', [ApiAbility::SalesInvoicesWrite->value]);

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/ateco/search?q=62')
        ->assertForbidden();
});

it('rejects bearer auth when the api key is expired', function () {
    $user = User::factory()->create();
    $token = $user->createApiToken(
        'expired',
        [ApiAbility::AtecoRead->value],
        now()->subDay(),
    );

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/ateco/search?q=62')
        ->assertUnauthorized();
});

it('creates a sales invoice with a bearer api key that has sales-invoices:write', function () {
    $user = User::factory()->create();
    $contact = Contact::factory()->create();
    $sequence = Sequence::factory()->create();
    $token = $user->createApiToken('billing', [ApiAbility::SalesInvoicesWrite->value]);

    $response = $this->withToken($token->plainTextToken)
        ->postJson('/api/v1/sales-invoices', salesInvoiceApiPayload($contact->id, $sequence->id));

    $response->assertOk();
    expect($response->json('invoice_id'))->not->toBeNull();
});

it('rejects sales invoice create when the api key lacks sales-invoices:write', function () {
    $user = User::factory()->create();
    $contact = Contact::factory()->create();
    $sequence = Sequence::factory()->create();
    $token = $user->createApiToken('ateco-only', [ApiAbility::AtecoRead->value]);

    $this->withToken($token->plainTextToken)
        ->postJson('/api/v1/sales-invoices', salesInvoiceApiPayload($contact->id, $sequence->id))
        ->assertForbidden();
});

it('still allows session auth without a personal access token', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/api/v1/ateco/search?q=62')
        ->assertOk();
});

it('issues fatt_ prefixed secrets and stores only the hash', function () {
    $user = User::factory()->create();
    $newToken = $user->createApiToken('check-hash', [ApiAbility::AtecoRead->value]);

    $stored = PersonalAccessToken::query()->findOrFail($newToken->accessToken->id);

    expect($newToken->plainTextToken)->toStartWith('fatt_')
        ->and($newToken->plainTextToken)->not->toContain('|')
        ->and($stored->token)->not->toBe($newToken->plainTextToken)
        ->and($stored->token)->toBe(hash('sha256', $newToken->plainTextToken));
});
