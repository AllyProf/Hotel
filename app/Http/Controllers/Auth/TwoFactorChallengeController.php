<?php

namespace App\Http\Controllers\Auth;

use App\Auditing\AuthAuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Hotel;
use App\Models\User;
use App\Services\Auth\HotelAccessPolicyService;
use App\Services\LoginTwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public function __construct(
        private LoginTwoFactorService $twoFactor,
        private AuthAuditLogger $authAudit,
        private HotelAccessPolicyService $accessPolicy,
    ) {}

    public function create(Request $request): View|RedirectResponse
    {
        if (! $this->twoFactor->pendingUserId($request)) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $userId = $this->twoFactor->pendingUserId($request);
        if (! $userId) {
            return redirect()->route('login')->with('error', __('Your verification session expired. Sign in again.'));
        }

        $user = User::query()->find($userId);
        if (! $user || ! $user->accountIsActive()) {
            $this->twoFactor->clear($request);

            return redirect()->route('login')->with('error', __('Unable to verify this sign-in.'));
        }

        if (! $this->twoFactor->verify($request, $user, (string) $request->input('code'))) {
            return back()->withErrors(['code' => __('Invalid or expired verification code.')]);
        }

        if ($user->hotel_id && ! $user->isPlatformOwner()) {
            $hotel = Hotel::query()->find($user->hotel_id);
            if ($hotel) {
                [$allowed, $message] = $this->accessPolicy->canAccess($hotel, $request);
                if (! $allowed) {
                    $this->twoFactor->clear($request);

                    return redirect()->route('login')->with('error', $message);
                }
            }
        }

        $remember = (bool) $request->session()->pull('login.remember', false);
        $this->twoFactor->clear($request);

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $this->authAudit->twoFactorPassed($user);
        $this->authAudit->loginSucceeded($user, $request);

        $fallback = $user->isPlatformOwner()
            ? route('dashboard')
            : route('hotel.dashboard');
        $destination = $request->session()->pull('url.intended', $fallback);
        $request->session()->put('login.welcome', true);
        $request->session()->put('login.welcome_to', $destination);

        return redirect()->route('welcome')
            ->withoutCookie('sidebar_style')
            ->withoutCookie('sidebar_manual');
    }

    public function resend(Request $request): RedirectResponse
    {
        $userId = $this->twoFactor->pendingUserId($request);
        if (! $userId) {
            return redirect()->route('login');
        }

        $user = User::query()->findOrFail($userId);
        if (! $user->accountIsActive()) {
            $this->twoFactor->clear($request);

            return redirect()->route('login')->with('error', __('Unable to verify this sign-in.'));
        }
        $this->twoFactor->issue($request, $user);

        return back()->with('success', __('A new verification code was sent.'));
    }
}
