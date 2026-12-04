<?php

use App\Models\User;

test('ateco search requires sanctum authentication', function () {
    $this->getJson('/api/v1/ateco/search?q=62')->assertUnauthorized();
});

test('ateco search requires at least two characters', function () {
    $this->actingAs(User::factory()->create());

    $this->getJson('/api/v1/ateco/search?q=6')
        ->assertOk()
        ->assertExactJson([]);
});

test('ateco search returns no more than fifty matching codes', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->getJson('/api/v1/ateco/search?q=62')
        ->assertOk()
        ->assertJsonStructure(['*' => ['code', 'description', 'coefficienti', 'coefficiente']]);

    expect(count($response->json()))->toBeLessThanOrEqual(50);
});

test('ateco search includes forfettario coefficients for leaf matches', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->getJson('/api/v1/ateco/search?q=62.10.00')
        ->assertOk()
        ->assertJsonFragment([
            'code' => '62.10.00',
            'description' => 'Attività di programmazione informatica',
            'coefficienti' => [67],
            'coefficiente' => 67,
        ]);

    expect($response->json())->not->toBeEmpty();
});
