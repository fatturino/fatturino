<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\TransientToken;
use Symfony\Component\HttpFoundation\Response;

class RequireApiAbility
{
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(401);
        }

        if (! method_exists($user, 'currentSanctumAccessToken')) {
            return $next($request);
        }

        $token = $user->currentSanctumAccessToken();

        // First-party session: TransientToken grants every ability.
        if ($token === null || $token instanceof TransientToken) {
            return $next($request);
        }

        if (! $user->sanctumTokenCan($ability)) {
            abort(403, 'API key missing required ability.');
        }

        return $next($request);
    }
}
