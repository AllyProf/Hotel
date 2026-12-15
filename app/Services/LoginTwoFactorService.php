<?php

namespace App\Services;

use App\Models\User;
use App\Services\Auth\HotelAccessPolicyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

class LoginTwoFactorService
{
    public function requiresChallenge(User $user): bool
    {
        try {
            $security = app(PlatformSettingsService::class)->security();
        } catch (\Throwable) {
            $security = [
                'two_factor_platform_owner' => true,
                'two_factor_hotel_admin' => true,
            ];
        }

        if ($user->isPlatformOwner()) {
            return (bool) ($security['two_factor_platform_owner'] ?? true);
        }

        if ($user->isHotelAdmin()) {
            return (bool) ($security['two_factor_hotel_admin'] ?? true);
        }

        if ($user->isHotelStaff() && $user->hotel_id) {
            $hotel = $user->relationLoaded('hotel') ? $user->hotel : $user->hotel()->first();
            $staffPolicy = false;
            if ($hotel) {
                $access = app(HotelAccessPolicyService::class)->settings($hotel);
                $staffPolicy = (bool) ($access['two_factor_staff'] ?? false);
            }

            return $staffPolicy || (bool) $user->two_factor_enabled;
        }

        return false;
    }

    public function issue(Request $request, User $user): void
    {
        $code = (string) random_int(100000, 999999);
        $key = $this->cacheKey($user->id);

        Cache::put($key, [
            'code_hash' => hash('sha256', $code),
            'expires_at' => now()->addMinutes(10)->timestamp,
        ], now()->addMinutes(10));

        $request->session()->put('login.two_factor_user_id', $user->id);

        Mail::raw(
            __("Your :app sign-in code is :code. It expires in 10 minutes.", [
                'app' => config('app.name', 'Hotel SaaS'),
                'code' => $code,
            ]),
            function ($message) use ($user) {
                $message->to($user->email, $user->name)
                    ->subject(__('Sign-in verification code'));
            }
        );

        // Local log mailer: surface the code so developers are not blocked.
        if (app()->environment('local') && config('mail.default') === 'log') {
            $request->session()->flash('two_factor_dev_code', $code);
        }
    }

    public function pendingUserId(Request $request): ?int
    {
        $id = $request->session()->get('login.two_factor_user_id');

        return $id ? (int) $id : null;
    }

    public function verify(Request $request, User $user, string $code): bool
    {
        $payload = Cache::get($this->cacheKey($user->id));
        if (! is_array($payload)) {
            return false;
        }

        if ((int) ($payload['expires_at'] ?? 0) < now()->timestamp) {
            Cache::forget($this->cacheKey($user->id));

            return false;
        }

        $ok = hash_equals((string) ($payload['code_hash'] ?? ''), hash('sha256', trim($code)));
        if ($ok) {
            Cache::forget($this->cacheKey($user->id));
        }

        return $ok;
    }

    public function clear(Request $request): void
    {
        $userId = $this->pendingUserId($request);
        if ($userId) {
            Cache::forget($this->cacheKey($userId));
        }
        $request->session()->forget(['login.two_factor_user_id', 'login.remember']);
    }

    private function cacheKey(int $userId): string
    {
        return 'login.2fa.'.$userId;
    }
}
