<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks hotel operational routes when the property is inactive or has overdue SaaS invoices.
 * Allows billing, profile, logout, locale, and read-only audit/invoice pages.
 */
class EnsureHotelSubscription
{
    /** @var list<string> */
    private array $allowedRouteNames = [
        'hotel.dashboard',
        'hotel.invoices.index',
        'hotel.invoices.show',
        'hotel.invoices.print',
        'hotel.audit-logs.index',
        'hotel.audit-logs.export',
        'hotel.logs.index',
        'profile.edit',
        'profile.update',
        'profile.avatar.update',
        'profile.avatar.destroy',
        'logout',
        'locale.update',
        'stop-impersonating',
        'welcome',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->isPlatformOwner() || ! $user->hotel_id) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();
        if ($routeName && in_array($routeName, $this->allowedRouteNames, true)) {
            return $next($request);
        }

        $hotel = $user->hotel()->with('plan')->first();
        if (! $hotel) {
            return $next($request);
        }

        if (! $hotel->isActive()) {
            return $this->deny($request, __('This hotel account is inactive. Contact platform support.'));
        }

        if ($hotel->hasOverdueSaasInvoice()) {
            return $this->deny(
                $request,
                __('Your hotel has an overdue subscription invoice. Pay invoices to restore full access.')
            );
        }

        return $next($request);
    }

    private function deny(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            abort(402, $message);
        }

        return redirect()
            ->route('hotel.invoices.index')
            ->with('error', $message);
    }
}
