<?php

namespace App\Http\Middleware;

use App\Support\FiscalYearConfirmation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceFiscalYearConfirmation
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! FiscalYearConfirmation::needsConfirmation()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('app.fiscal_year_review.json_required'),
                'code' => 'fiscal_year_confirmation_required',
            ], 409);
        }

        return redirect()->route('fiscal-year.review');
    }
}
