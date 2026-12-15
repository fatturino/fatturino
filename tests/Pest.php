<?php

use App\Enums\ApiAbility;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Mcp\Server\Registrar as McpRegistrar;
use Laravel\Passport\Passport;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->in('Unit');

pest()->extend(TestCase::class)
    ->in('Integration');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function salesInvoiceApiPayload(int $contactId, int $sequenceId): array
{
    return [
        'contact_id' => $contactId,
        'sequence_id' => $sequenceId,
        'date' => '2026-05-21',
        'document_type' => 'TD01',
        'vat_payability' => 'I',
        'lines' => [
            [
                'description' => 'Linea API Sanctum',
                'quantity' => 1,
                'unit_price' => 100,
                'vat_rate' => 'R22',
            ],
        ],
    ];
}

/**
 * Authenticate for MCP tool tests with Passport scopes (mcp:use + domain abilities).
 *
 * @param  list<ApiAbility|string>|null  $abilities  Domain abilities; null = all MCP abilities
 */
function mcpActingAs(User $user, ?array $abilities = null): Authenticatable
{
    $domain = $abilities === null
        ? ApiAbility::mcpValues()
        : array_map(
            static fn (ApiAbility|string $ability): string => $ability instanceof ApiAbility
                ? $ability->value
                : $ability,
            $abilities,
        );

    return Passport::actingAs($user, array_values(array_unique([
        McpRegistrar::OAUTH_SCOPE,
        ...$domain,
    ])));
}
