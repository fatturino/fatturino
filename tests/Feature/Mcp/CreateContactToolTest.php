<?php

use App\Enums\ApiAbility;
use App\Mcp\Servers\FatturinoServer;
use App\Mcp\Tools\CreateContactTool;
use App\Models\Contact;
use App\Models\User;

it('creates a supplier contact via mcp', function () {
    $user = User::factory()->create();
    mcpActingAs($user, [ApiAbility::ContactsWrite]);

    FatturinoServer::actingAs($user)->tool(CreateContactTool::class, [
        'name' => 'Fornitore Estero MCP',
        'country' => 'DE',
        'vat_number' => 'DE123456789',
        'email' => 'fornitore@example.test',
        'city' => 'Berlin',
    ])
        ->assertOk()
        ->assertStructuredContentPaths([
            'name' => 'Fornitore Estero MCP',
            'country' => 'DE',
            'email' => 'fornitore@example.test',
            'is_supplier' => true,
        ]);

    $contact = Contact::query()->where('name', 'Fornitore Estero MCP')->first();

    expect($contact)->not->toBeNull()
        ->and($contact->getAttributes()['is_supplier'])->toBeTruthy()
        ->and($contact->country_code)->toBe('DE')
        ->and($contact->vat_number)->toBe('DE123456789');
});

it('defaults country to IT and validates italian vat', function () {
    $user = User::factory()->create();
    mcpActingAs($user, [ApiAbility::ContactsWrite]);

    FatturinoServer::actingAs($user)->tool(CreateContactTool::class, [
        'name' => 'Fornitore IT',
        'vat_number' => '01234567897',
    ])
        ->assertOk()
        ->assertStructuredContentPaths([
            'name' => 'Fornitore IT',
            'country' => 'IT',
            'is_supplier' => true,
        ]);
});

it('returns a tool error when name is missing', function () {
    $user = User::factory()->create();
    mcpActingAs($user, [ApiAbility::ContactsWrite]);

    FatturinoServer::actingAs($user)->tool(CreateContactTool::class, [
        'country' => 'IT',
    ])->assertHasErrors();

    expect(Contact::query()->count())->toBe(0);
});

it('returns a tool error for invalid italian vat number', function () {
    $user = User::factory()->create();
    mcpActingAs($user, [ApiAbility::ContactsWrite]);

    FatturinoServer::actingAs($user)->tool(CreateContactTool::class, [
        'name' => 'Bad VAT',
        'country' => 'IT',
        'vat_number' => '12345678901',
    ])->assertHasErrors();

    expect(Contact::query()->count())->toBe(0);
});

it('denies create_contact without contacts:write', function () {
    $user = User::factory()->create();
    mcpActingAs($user, [ApiAbility::ContactsRead]);

    FatturinoServer::actingAs($user)->tool(CreateContactTool::class, [
        'name' => 'No Write',
    ])->assertHasErrors(['Missing required ability: contacts:write']);
});

it('requires authentication for create_contact', function () {
    FatturinoServer::tool(CreateContactTool::class, [
        'name' => 'No Auth',
    ])->assertHasErrors(['Authentication required.']);
});
