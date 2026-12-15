<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHotelPermission
{
    /**
     * @param  string  $permissions  Pipe-separated permission keys (any one grants access).
     */
    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403);
        }

        $keys = array_values(array_filter(array_map('trim', explode('|', $permissions))));

        if ($keys === [] || $user->hasAnyPermission($keys)) {
            return $next($request);
        }

        abort(403, __('You do not have permission to access this module.'));
    }
}
