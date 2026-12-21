<?php

use App\Enums\ApiAbility;
use App\Models\Contact;
use App\Models\User;

it('searches contacts with a bearer api key that has contacts:read', function () {
    $user = User::factory()->create();
    Contact::factory()->create(['name' => 'Acme Searchable', 'email' => 'acme@example.test']);
    Contact::factory()->create(['name' => 'Other Co']);
    $token = $user->createApiToken('contacts', [ApiAbility::ContactsRead->value]);

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/contacts/search?q=Acme')
        ->assertOk()
        ->assertJsonPath('contacts.0.name', 'Acme Searchable')
        ->assertJsonCount(1, 'contacts');
});

it('rejects contact search when the api key lacks contacts:read', function () {
    $user = User::factory()->create();
    $token = $user->createApiToken('write-only', [ApiAbility::ContactsWrite->value]);

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/contacts/search?q=Acme')
        ->assertForbidden();
});

it('requires authentication for contact search', function () {
    $this->getJson('/api/v1/contacts/search?q=Acme')
        ->assertUnauthorized();
});

it('allows session auth without a personal access token for contact search', function () {
    $user = User::factory()->create();
    Contact::factory()->create(['name' => 'Session Contact']);

    $this->actingAs($user)
        ->getJson('/api/v1/contacts/search?q=Session')
        ->assertOk()
        ->assertJsonPath('contacts.0.name', 'Session Contact');
});

it('creates a supplier contact with a bearer api key that has contacts:write', function () {
    $user = User::factory()->create();
    $token = $user->createApiToken('contacts', [ApiAbility::ContactsWrite->value]);

    $this->withToken($token->plainTextToken)
        ->postJson('/api/v1/contacts', [
            'name' => 'Fornitore API',
            'country' => 'IT',
            'vat_number' => '01234567897',
            'email' => 'fornitore@example.test',
        ])
        ->assertCreated()
        ->assertJsonPath('name', 'Fornitore API')
        ->assertJsonPath('country', 'IT')
        ->assertJsonPath('is_supplier', true);

    $contact = Contact::query()->where('name', 'Fornitore API')->first();
    expect($contact)->not->toBeNull()
        ->and($contact->getAttributes()['is_supplier'])->toBeTruthy()
        ->and($contact->getAttributes()['is_customer'])->toBeFalsy();
});

it('rejects contact create when the api key lacks contacts:write', function () {
    $user = User::factory()->create();
    $token = $user->createApiToken('read-only', [ApiAbility::ContactsRead->value]);

    $this->withToken($token->plainTextToken)
        ->postJson('/api/v1/contacts', [
            'name' => 'Blocked',
            'country' => 'IT',
        ])
        ->assertForbidden();

    expect(Contact::query()->where('name', 'Blocked')->exists())->toBeFalse();
});

it('validates italian vat on contact create', function () {
    $user = User::factory()->create();
    $token = $user->createApiToken('contacts', [ApiAbility::ContactsWrite->value]);

    $this->withToken($token->plainTextToken)
        ->postJson('/api/v1/contacts', [
            'name' => 'Bad VAT',
            'country' => 'IT',
            'vat_number' => '12345678901',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['vat_number']);

    expect(Contact::query()->where('name', 'Bad VAT')->exists())->toBeFalse();
});
