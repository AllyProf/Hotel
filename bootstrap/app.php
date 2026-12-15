<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
        ]);
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo(function () {
            $user = auth()->user();

            if ($user?->isPlatformOwner()) {
                return route('dashboard');
            }

            return route('hotel.dashboard');
        });
        $middleware->alias([
            'platform.owner' => \App\Http\Middleware\EnsurePlatformOwner::class,
            'account.active' => \App\Http\Middleware\EnsureActiveAccount::class,
            'hotel.user' => \App\Http\Middleware\EnsureHotelUser::class,
            'plan.feature' => \App\Http\Middleware\EnsurePlanFeature::class,
            'plan.capability' => \App\Http\Middleware\EnsurePlanCapability::class,
            'hotel.admin' => \App\Http\Middleware\EnsureHotelAdmin::class,
            'hotel.permission' => \App\Http\Middleware\EnsureHotelPermission::class,
            'hotel.subscription' => \App\Http\Middleware\EnsureHotelSubscription::class,
            'hotel.access' => \App\Http\Middleware\EnsureHotelAccessRestrictions::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'webhooks/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $redirectForbidden = function (string $message, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            $fallback = $request->user()?->isPlatformOwner()
                ? route('dashboard')
                : route('hotel.dashboard');

            $previous = url()->previous();
            $target = ($previous && $previous !== $request->fullUrl()) ? $previous : $fallback;

            return redirect()
                ->to($target)
                ->with('error', $message !== '' ? $message : __('You do not have permission to access this page.'));
        };

        $exceptions->render(function (\Illuminate\Auth\Access\AuthorizationException $e, \Illuminate\Http\Request $request) use ($redirectForbidden) {
            return $redirectForbidden((string) $e->getMessage(), $request);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) use ($redirectForbidden) {
            if ($e->getStatusCode() !== 403) {
                return null;
            }

            return $redirectForbidden((string) $e->getMessage(), $request);
        });
    })->create();
