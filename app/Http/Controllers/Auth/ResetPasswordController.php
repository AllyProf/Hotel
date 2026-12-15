<?php

namespace App\Http\Controllers\Auth;

use App\Auditing\HotelAuditLogger;
use App\Auditing\Support\AuditContext;
use App\Http\Controllers\Controller;
use App\Models\HotelAuditEvent;
use App\Models\User;
use App\Services\Auth\SessionInvalidationService;
use App\Services\Staff\StaffInvitationService;
use App\Services\StaffProfileService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class ResetPasswordController extends Controller
{
    public function __construct(
        private HotelAuditLogger $hotelAudit,
        private SessionInvalidationService $sessions,
        private StaffProfileService $staffProfile,
    ) {}

    public function create(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = User::query()->where('email', $request->input('email'))->first();
        $passwordRules = ['required', 'confirmed'];
        if ($user?->hotel_id) {
            $hotel = $user->hotel;
            if ($hotel) {
                $passwordRules = $this->staffProfile->passwordValidationRules($hotel, false, false);
                $passwordRules[0] = 'required';
            }
        } else {
            $passwordRules[] = \Illuminate\Validation\Rules\Password::defaults();
        }

        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => $passwordRules,
        ]);

        if ($user
            && $user->account_status === User::STATUS_PENDING_ACTIVATION
            && ! app(StaffInvitationService::class)->isInviteUsable($user)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('This invitation is expired or revoked. Ask your administrator to send a new one.')]);
        }

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) use ($request) {
                $activatingInvitation = $user->account_status === User::STATUS_PENDING_ACTIVATION;
                if ($activatingInvitation && ! app(StaffInvitationService::class)->isInviteUsable($user)) {
                    return;
                }

                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'account_status' => $activatingInvitation
                        ? User::STATUS_ACTIVE
                        : $user->account_status,
                    'is_active' => $activatingInvitation ? true : $user->is_active,
                    'email_verified_at' => $activatingInvitation ? now() : $user->email_verified_at,
                    'failed_login_attempts' => 0,
                    'locked_until' => $activatingInvitation ? null : $user->locked_until,
                    'invitation_accepted_at' => $activatingInvitation ? now() : $user->invitation_accepted_at,
                    'invitation_delivery_status' => $activatingInvitation
                        ? StaffInvitationService::STATUS_ACCEPTED
                        : $user->invitation_delivery_status,
                ])->save();

                $this->sessions->invalidateUser($user);

                if ($activatingInvitation && $user->hotel_id) {
                    $this->hotelAudit->log(
                        (int) $user->hotel_id,
                        'staff.account_activated',
                        'Staff account activated from invitation',
                        $user,
                        ['account_status' => User::STATUS_ACTIVE],
                        HotelAuditEvent::CATEGORY_STAFF,
                        $user->name,
                        AuditContext::capture($user, $user->hotel_id),
                    );
                }

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', __($status))
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }
}