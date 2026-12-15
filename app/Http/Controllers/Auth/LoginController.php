<?php

namespace App\Http\Controllers\Auth;

use App\Auditing\AuthAuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Hotel;
use App\Models\User;
use App\Services\Auth\HotelAccessPolicyService;
use App\Services\Auth\SessionInvalidationService;
use App\Services\LoginTwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private LoginTwoFactorService $twoFactor,
        private AuthAuditLogger $authAudit,
        private HotelAccessPolicyService $accessPolicy,
        private SessionInvalidationService $sessions,
    ) {}

    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()->isPlatformOwner()
                ? redirect()->route('dashboard')
                : redirect()->route('hotel.dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');
        $candidate = User::query()->where('email', $credentials['email'])->first();

        if ($candidate?->account_status === User::STATUS_LOCKED) {
            if ($candidate->locked_until && $candidate->locked_until->lte(now())) {
                $candidate->forceFill([
                    'account_status' => User::STATUS_ACTIVE,
                    'is_active' => true,
                    'failed_login_attempts' => 0,
                    'locked_until' => null,
                ])->save();
            } else {
                return back()
                    ->withInput($request->only('email', 'remember'))
                    ->with('error', __('This account is locked. Contact your hotel administrator.'));
            }
        }

        if (! Auth::attempt($credentials, $remember)) {
            $this->authAudit->loginFailed((string) $credentials['email'], $request);
            if ($candidate?->account_status === User::STATUS_ACTIVE) {
                $this->recordFailedAttempt($candidate);
            }

            return back()
                ->withInput($request->only('email', 'remember'))
                ->with('error', __('Invalid email or password.'));
        }

        $user = Auth::user();

        if (! $user->accountIsActive()) {
            $this->authAudit->deactivatedBlocked($user);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email', 'remember'))
                ->with('error', __('Your account is not active. Contact your hotel administrator.'));
        }

        if ($user->hotel_id && ! $user->isPlatformOwner()) {
            $hotel = Hotel::query()->find($user->hotel_id);
            if ($hotel) {
                [$allowed, $message] = $this->accessPolicy->canAccess($hotel, $request);
                if (! $allowed) {
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    return back()
                        ->withInput($request->only('email', 'remember'))
                        ->with('error', $message);
                }
            }
        }

        if ($this->twoFactor->requiresChallenge($user)) {
            Auth::logout();
            $request->session()->put('login.remember', $remember);
            $this->twoFactor->issue($request, $user);

            return redirect()->route('two-factor.challenge');
        }

        $request->session()->regenerate();
        $this->authAudit->loginSucceeded($user, $request);

        return $this->redirectAfterLogin($request, $user);
    }

    private function recordFailedAttempt(User $candidate): void
    {
        $hotel = $candidate->hotel_id ? Hotel::query()->find($candidate->hotel_id) : null;
        $lockout = $hotel
            ? $this->accessPolicy->lockoutConfig($hotel)
            : ['max_attempts' => 5, 'lockout_minutes' => 15];
        $maxAttempts = (int) $lockout['max_attempts'];
        $lockoutMinutes = (int) $lockout['lockout_minutes'];

        $locked = DB::transaction(function () use ($candidate, $maxAttempts, $lockoutMinutes) {
            $user = User::query()->lockForUpdate()->find($candidate->id);
            if (! $user || $user->account_status !== User::STATUS_ACTIVE) {
                return null;
            }

            $attempts = min($maxAttempts, ((int) $user->failed_login_attempts) + 1);
            $user->failed_login_attempts = $attempts;

            if ($attempts < $maxAttempts) {
                $user->save();

                return null;
            }

            $user->forceFill([
                'account_status' => User::STATUS_LOCKED,
                'is_active' => false,
                'locked_until' => now()->addMinutes($lockoutMinutes),
            ])->save();

            return $user->fresh();
        });

        if ($locked) {
            $this->sessions->invalidateUser($locked);
            $this->authAudit->accountLocked($locked, (int) $locked->failed_login_attempts);
        }
    }

    private function redirectAfterLogin(Request $request, $user): RedirectResponse
    {
        $fallback = $user->isPlatformOwner()
            ? route('dashboard')
            : route('hotel.dashboard');
        $destination = $request->session()->pull('url.intended', $fallback);

        $request->session()->put('login.welcome', true);
        $request->session()->put('login.welcome_to', $destination);

        // Each login starts on the system default (charcoal) sidebar.
        return $this->forgetSidebarPreferenceCookies(redirect()->route('welcome'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user) {
            $this->authAudit->logout($user);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->forgetSidebarPreferenceCookies(redirect()->route('login'));
    }

    private function forgetSidebarPreferenceCookies(RedirectResponse $response): RedirectResponse
    {
        return $response
            ->withoutCookie('sidebar_style')
            ->withoutCookie('sidebar_manual');
    }
}