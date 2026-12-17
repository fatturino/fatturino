<?php

namespace App\Auth;

use App\Models\Concerns\HasSanctumApiTokens;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Laravel\Sanctum\Events\TokenAuthenticated;
use Laravel\Sanctum\Guard;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\Sanctum;
use Laravel\Sanctum\TransientToken;

/**
 * Sanctum guard that attaches tokens via withSanctumAccessToken() so User can
 * keep Passport's OAuthenticatable withAccessToken(?ScopeAuthorizable).
 */
class SanctumGuard extends Guard
{
    public function __invoke(Request $request)
    {
        foreach (Arr::wrap(config('sanctum.guard', 'web')) as $guard) {
            if ($user = $this->auth->guard($guard)->user()) {
                return $this->supportsTokens($user)
                    ? $user->withSanctumAccessToken(new TransientToken)
                    : $user;
            }
        }

        if ($token = $this->getTokenFromRequest($request)) {
            $model = Sanctum::$personalAccessTokenModel;

            $accessToken = $model::findToken($token);

            if (! $this->isValidAccessToken($accessToken) ||
                ! $this->supportsTokens($accessToken->tokenable)) {
                return;
            }

            $tokenable = $accessToken->tokenable->withSanctumAccessToken($accessToken);

            event(new TokenAuthenticated($accessToken));

            if ($this->trackLastUsedAt) {
                $accessToken->forceFill(['last_used_at' => now()])->save();
            }

            return $tokenable;
        }
    }

    protected function supportsTokens($tokenable = null): bool
    {
        if (! $tokenable) {
            return false;
        }

        $traits = class_uses_recursive($tokenable);

        return isset($traits[HasApiTokens::class])
            || isset($traits[HasSanctumApiTokens::class]);
    }
}
