<?php

declare(strict_types=1);

namespace App\Cloud;

use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Contracts\TenantCouldNotBeIdentifiedException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cloud edge fallback when the request Host is not a registered tenant domain.
 *
 * The Ploi base site (e.g. cbfatt01.fatturino.it) shares the tenant app document
 * root, so probes and accidental visits hit this path. Browser traffic is sent
 * to the public marketing site; API/JSON clients get a plain 404.
 */
final class HandleUnknownTenantDomain
{
    public function __invoke(
        TenantCouldNotBeIdentifiedException $exception,
        Request $request,
        Closure $next,
    ): Response {
        if ($this->shouldRedirect($request)) {
            return redirect()->away($this->publicUrl());
        }

        abort(404);
    }

    private function shouldRedirect(Request $request): bool
    {
        return in_array($request->method(), ['GET', 'HEAD'], true)
            && ! $request->expectsJson();
    }

    private function publicUrl(): string
    {
        $url = rtrim((string) config('cloud.public_url', 'https://fatturino.it'), '/');

        return $url !== '' ? $url : 'https://fatturino.it';
    }
}
