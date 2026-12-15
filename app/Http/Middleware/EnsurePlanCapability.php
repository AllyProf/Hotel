<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlanCapability
{
    public function handle(Request $request, Closure $next, string $capability): Response
    {
        $hotel = $request->user()?->hotel()->with('plan')->first();

        if (! $hotel?->hasCapability($capability)) {
            abort(403, __('This capability is not included in your subscription plan. Upgrade to unlock it.'));
        }

        return $next($request);
    }
}
