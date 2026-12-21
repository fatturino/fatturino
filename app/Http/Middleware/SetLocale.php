<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetLocale
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $preferred = $user?->preferred_locale;
        $available = config('app.available_locales', []);

        if (is_string($preferred) && in_array($preferred, $available, true)) {
            app()->setLocale($preferred);
        }

        return $next($request);
    }
}
