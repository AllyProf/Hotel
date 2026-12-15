<?php

namespace App\Providers;

use App\Models\Branch;
use App\Models\CmReservation;
use App\Models\Hotel;
use App\Models\HotelRole;
use App\Models\HotelRoom;
use App\Models\HotelRoomPhoto;
use App\Models\HotelSecurityAccessCredential;
use App\Models\HotelSecurityAlert;
use App\Models\HotelSecurityCheckpoint;
use App\Models\HotelSecurityDevice;
use App\Models\HotelSecurityEvidence;
use App\Models\HotelSecurityIncident;
use App\Models\HotelSecurityPatrol;
use App\Models\HotelSecurityPersonnel;
use App\Models\HotelSecurityShift;
use App\Models\HotelSecurityVisitor;
use App\Models\User;
use App\Services\BranchContextService;
use App\Services\HotelMenuService;
use App\Services\PlatformSettingsService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFour();
        Gate::policy(Hotel::class, \App\Policies\HotelSecurityPolicy::class);
        $this->applyPlatformRuntimeConfig();
        $this->configurePasswordDefaults();
        $this->configureRateLimiting();
        $this->registerHotelScopedBindings();

        View::composer('layouts.partials._sidebar-hotel', function ($view) {
            $user = auth()->user();
            if ($user) {
                $user->loadMissing('hotelRole');
            }
            $hotel = $user?->hotel()?->with('plan')->first();
            $sidebarGroups = $hotel
                ? app(HotelMenuService::class)->sidebarGroups($hotel, $user)
                : [];

            $view->with([
                'hotel' => $hotel,
                'sidebarGroups' => $sidebarGroups,
            ]);
        });

        View::composer('layouts.partials._header', function ($view) {
            $user = auth()->user();
            $branchContext = app(BranchContextService::class);
            $hotel = $user?->hotel;
            $headerBrand = $hotel?->display_name ?: $hotel?->name;
            if (! $headerBrand && $user?->isPlatformOwner()) {
                try {
                    $headerBrand = app(PlatformSettingsService::class)->appName();
                } catch (\Throwable) {
                    $headerBrand = config('app.name');
                }
            }

            $view->with([
                'showBranchSwitcher' => $branchContext->shouldShowSwitcher($user),
                'switcherBranches' => $branchContext->availableBranches($user),
                'activeBranch' => $branchContext->activeBranch($user),
                'headerBrand' => $headerBrand,
            ]);
        });

        View::composer(['layouts.app', 'layouts.auth', 'auth.*'], function ($view) {
            try {
                $platform = app(PlatformSettingsService::class);
                $branding = $platform->branding();
                $view->with([
                    'platformBrandColor' => $branding['brand_color'] ?? '#940000',
                    'platformBrandColorDark' => $branding['brand_color_dark'] ?? '#7a0000',
                    'platformLogoUrl' => $platform->logoUrl(),
                    'platformFaviconUrl' => $platform->faviconUrl(),
                    'platformLoginBgUrl' => $platform->loginBackgroundUrl(),
                    'platformAppName' => $platform->appName(),
                ]);
            } catch (\Throwable) {
                $view->with([
                    'platformBrandColor' => '#940000',
                    'platformBrandColorDark' => '#7a0000',
                    'platformLogoUrl' => null,
                    'platformFaviconUrl' => null,
                    'platformLoginBgUrl' => null,
                    'platformAppName' => config('app.name', 'Hotel SaaS'),
                ]);
            }
        });
    }

    private function applyPlatformRuntimeConfig(): void
    {
        try {
            app(PlatformSettingsService::class)->applyRuntimeConfig();
        } catch (\Throwable) {
            //
        }
    }

    private function configurePasswordDefaults(): void
    {
        PasswordRule::defaults(function () {
            $min = 8;
            $mixed = true;
            $numbers = true;
            $uncompromised = true;
            try {
                $security = app(PlatformSettingsService::class)->security();
                $min = max(6, (int) ($security['password_min_length'] ?? 8));
                $mixed = (bool) ($security['password_require_mixed_case'] ?? true);
                $numbers = (bool) ($security['password_require_numbers'] ?? true);
                $uncompromised = (bool) ($security['password_require_uncompromised'] ?? true);
            } catch (\Throwable) {
                //
            }

            $rule = PasswordRule::min($min);
            if ($mixed) {
                $rule = $rule->mixedCase();
            }
            if ($numbers) {
                $rule = $rule->numbers();
            }
            if ($uncompromised) {
                $rule = $rule->uncompromised();
            }

            return $rule;
        });
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $email = strtolower((string) $request->input('email'));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('password-reset', function (Request $request) {
            return Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip());
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by((string) $request->session()->getId());
        });
    }

    /**
     * Resolve hotel-owned route models only within the signed-in hotel.
     * Prevents cross-hotel IDOR between Primeland, Demo Grand, and future hotels.
     */
    private function registerHotelScopedBindings(): void
    {
        $hotelOwned = function (string $modelClass) {
            return function ($value) use ($modelClass) {
                $hotelId = auth()->user()?->hotel_id;
                abort_unless($hotelId, 404);

                return $modelClass::query()
                    ->where('hotel_id', $hotelId)
                    ->whereKey($value)
                    ->firstOrFail();
            };
        };

        // Only bind params that are uniquely hotel-owned across routes.
        // Do NOT bind {plan} (admin SaaS plans) or {item} (bar/stores/lost-found conflict).
        Route::bind('room', $hotelOwned(HotelRoom::class));
        Route::bind('reservation', $hotelOwned(CmReservation::class));
        Route::bind('role', $hotelOwned(HotelRole::class));
        Route::bind('branch', $hotelOwned(Branch::class));
        Route::bind('photo', $hotelOwned(HotelRoomPhoto::class));

        Route::bind('staff', function ($value) {
            $hotelId = auth()->user()?->hotel_id;
            abort_unless($hotelId, 404);

            return User::query()
                ->where('hotel_id', $hotelId)
                ->whereKey($value)
                ->firstOrFail();
        });

        Route::bind('securityPersonnel', $hotelOwned(HotelSecurityPersonnel::class));
        Route::bind('securityDevice', $hotelOwned(HotelSecurityDevice::class));
        Route::bind('securityVisitor', $hotelOwned(HotelSecurityVisitor::class));
        Route::bind('securityShift', $hotelOwned(HotelSecurityShift::class));
        Route::bind('securityPatrol', $hotelOwned(HotelSecurityPatrol::class));
        Route::bind('securityCheckpoint', $hotelOwned(HotelSecurityCheckpoint::class));
        Route::bind('securityIncident', $hotelOwned(HotelSecurityIncident::class));
        Route::bind('securityAlert', $hotelOwned(HotelSecurityAlert::class));
        Route::bind('securityCredential', $hotelOwned(HotelSecurityAccessCredential::class));
        Route::bind('securityEvidence', $hotelOwned(HotelSecurityEvidence::class));
    }
}
