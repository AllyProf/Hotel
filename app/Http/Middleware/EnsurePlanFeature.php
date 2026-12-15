<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlanFeature
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $hotel = $request->user()?->hotel()->with('plan')->first();
        $features = array_values(array_filter(array_map('trim', explode('|', $feature))));

        if ($features === [] || ! $hotel?->hasAnyFeature($features)) {
            abort(403, __('This feature is not included in your subscription plan.'));
        }

        return $next($request);
    }
}
