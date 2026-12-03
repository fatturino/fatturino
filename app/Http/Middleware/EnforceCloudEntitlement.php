<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class EnforceCloudEntitlement
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('cloud.enabled')) {
            return $next($request);
        }

        if ($this->hasAccess()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Cloud subscription required.',
                'code' => 'payment_required',
            ], 402);
        }

        return response()->view('cloud.subscription-required', status: 402);
    }

    private function hasAccess(): bool
    {
        $status = config('cloud.billing.status');

        if ($status === 'active' || $status === 'comped') {
            return true;
        }

        if ($status === 'expired') {
            return false;
        }

        $accessUntil = config('cloud.billing.access_until');

        if (! is_string($accessUntil) || $accessUntil === '') {
            // Complimentary without an end date still allows access (sales off / mis-sync).
            return $status === 'complimentary' || $status === null;
        }

        try {
            return now()->lte(Carbon::parse($accessUntil));
        } catch (\Throwable) {
            return false;
        }
    }
}
