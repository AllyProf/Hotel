<?php

namespace App\Http\Middleware;

use App\Models\Hotel;
use App\Services\Auth\HotelAccessPolicyService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureHotelAccessRestrictions
{
    public function __construct(private HotelAccessPolicyService $accessPolicy) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->isPlatformOwner()) {
            return $next($request);
        }

        if (! $user->hotel_id) {
            return $next($request);
        }

        $hotel = $user->relationLoaded('hotel') ? $user->hotel : Hotel::query()->find($user->hotel_id);
        if (! $hotel) {
            return $next($request);
        }

        [$allowed, $message] = $this->accessPolicy->canAccess($hotel, $request);
        if ($allowed) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return redirect()
            ->route('login')
            ->with('error', $message ?? __('Access restricted.'));
    }
}