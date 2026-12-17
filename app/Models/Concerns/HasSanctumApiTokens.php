<?php

namespace App\Models\Concerns;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

/**
 * Sanctum personal access token storage alongside Passport's HasApiTokens.
 *
 * Passport keeps tokens()/createToken(); this concern owns apiTokens()/createApiToken().
 * Dual-aware withAccessToken/tokenCan live on User (trait method collision).
 */
trait HasSanctumApiTokens
{
    /**
     * Sanctum access token (PAT or TransientToken) for the current request.
     */
    protected mixed $sanctumAccessToken = null;

    /**
     * @return MorphMany<PersonalAccessToken, $this>
     */
    public function apiTokens(): MorphMany
    {
        return $this->morphMany(Sanctum::$personalAccessTokenModel, 'tokenable');
    }

    /**
     * @param  list<string>  $abilities
     */
    public function createApiToken(string $name, array $abilities = [], ?DateTimeInterface $expiresAt = null): NewAccessToken
    {
        $plainTextToken = $this->generateApiTokenString();

        $token = $this->apiTokens()->create([
            'name' => $name,
            'token' => hash('sha256', $plainTextToken),
            'abilities' => $abilities,
            'expires_at' => $expiresAt,
        ]);

        // Plain secret only (fatt_…): findToken hashes the whole bearer string when no "|".
        return new NewAccessToken($token, $plainTextToken);
    }

    public function generateApiTokenString(): string
    {
        return sprintf(
            '%s%s%s',
            config('sanctum.token_prefix', ''),
            $tokenEntropy = Str::random(40),
            hash('crc32b', $tokenEntropy)
        );
    }
}
