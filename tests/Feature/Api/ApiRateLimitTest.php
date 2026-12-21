<?php

use App\Enums\ApiAbility;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;

it('throttles api v1 requests when the api limiter is exceeded', function () {
    RateLimiter::for('api', function () {
        return Limit::perMinute(1)->by('api-rate-limit-test');
    });

    $user = User::factory()->create();
    $token = $user->createApiToken('throttle', [ApiAbility::AtecoRead->value]);

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/ateco/search?q=62')
        ->assertOk();

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/ateco/search?q=62')
        ->assertStatus(429);
});
