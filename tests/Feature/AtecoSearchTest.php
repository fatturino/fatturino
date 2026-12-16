<?php

use App\Models\User;

test('api ateco search requires sanctum authentication', function () {
    $this->getJson('/api/v1/ateco/search?q=62')->assertUnauthorized();
});

test('company settings ateco search requires authentication', function () {
    $this->getJson(route('settings.company.ateco.search', ['q' => '62']))
        ->assertUnauthorized();
});

test('company settings ateco search requires at least two characters', function () {
    $this->actingAs(User::factory()->create());

    $this->getJson(route('settings.company.ateco.search', ['q' => '6']))
        ->assertOk()
        ->assertExactJson([]);
});

test('company settings ateco search returns no more than fifty matching codes', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->getJson(route('settings.company.ateco.search', ['q' => '62']))
        ->assertOk()
        ->assertJsonStructure(['*' => ['code', 'description', 'coefficienti', 'coefficiente']]);

    expect(count($response->json()))->toBeLessThanOrEqual(50);
});

test('company settings ateco search includes forfettario coefficients for leaf matches', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->getJson(route('settings.company.ateco.search', ['q' => '62.10.00']))
        ->assertOk()
        ->assertJsonFragment([
            'code' => '62.10.00',
            'description' => 'Attività di programmazione informatica',
            'coefficienti' => [67],
            'coefficiente' => 67,
        ]);

    expect($response->json())->not->toBeEmpty();
});

test('api ateco search still works for authenticated sanctum clients', function () {
    $this->actingAs(User::factory()->create());

    $this->getJson('/api/v1/ateco/search?q=62.10.00')
        ->assertOk()
        ->assertJsonFragment([
            'code' => '62.10.00',
            'coefficienti' => [67],
            'coefficiente' => 67,
        ]);
});
