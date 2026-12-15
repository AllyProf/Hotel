<?php

namespace App\Auditing;

use App\Auditing\Support\AuditContext;
use App\Models\Hotel;
use App\Models\HotelAuditEvent;
use App\Models\HotelLoginAttempt;
use App\Models\User;
use Illuminate\Http\Request;

class AuthAuditLogger
{
    public function __construct(
        private PlatformAuditLogger $platform,
        private HotelAuditLogger $hotel,
    ) {}

    public function loginSucceeded(User $user, Request $request): void
    {
        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
            'failed_login_attempts' => 0,
        ])->save();

        if ($user->hotel_id && ! $user->isPlatformOwner()) {
            HotelLoginAttempt::query()->create([
                'hotel_id' => $user->hotel_id,
                'user_id' => $user->id,
                'email' => $user->email,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'succeeded' => true,
                'created_at' => now(),
            ]);
        }

        $this->write($user, 'auth.login', 'Signed in', [
            'email' => $user->email,
            'remember' => $request->boolean('remember'),
        ]);
    }

    public function loginFailed(string $email, Request $request, ?string $failureReason = null): void
    {
        $context = AuditContext::capture();
        $this->platform->log(
            action: 'auth.login_failed',
            summary: 'Failed sign-in for '.$email,
            details: ['email' => $email],
            context: $context,
        );

        $candidate = User::query()->where('email', $email)->first();
        if ($candidate && $candidate->hotel_id && ! $candidate->isPlatformOwner()) {
            $hotel = Hotel::query()->find($candidate->hotel_id);
            if ($hotel) {
                HotelLoginAttempt::query()->create([
                    'hotel_id' => $hotel->id,
                    'user_id' => $candidate->id,
                    'email' => $email,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'succeeded' => false,
                    'failure_reason' => $failureReason ?? 'invalid_credentials',
                    'created_at' => now(),
                ]);

                $this->hotel->log(
                    hotel: $hotel,
                    event: 'auth.login_failed',
                    summary: 'Failed sign-in attempt',
                    subject: $candidate,
                    properties: ['email' => $email, 'failure_reason' => $failureReason ?? 'invalid_credentials'],
                    category: HotelAuditEvent::CATEGORY_AUTH,
                    subjectDisplay: $email,
                    context: $context,
                );
            }
        }
    }

    public function logout(User $user): void
    {
        $this->write($user, 'auth.logout', 'Signed out', ['email' => $user->email]);
    }

    public function twoFactorPassed(User $user): void
    {
        $this->write($user, 'auth.two_factor_passed', 'Passed two-factor verification', [
            'email' => $user->email,
        ]);
    }

    public function deactivatedBlocked(User $user): void
    {
        $this->write($user, 'auth.deactivated_blocked', 'Blocked sign-in for deactivated account', [
            'email' => $user->email,
        ]);
    }

    public function accountLocked(User $user, int $attempts): void
    {
        $this->write($user, 'staff.account_locked', 'Account locked after repeated failed sign-in attempts', [
            'failed_attempts' => $attempts,
            'locked_until' => $user->locked_until?->toIso8601String(),
        ]);
    }

    /** @param  array<string, mixed>  $details */
    private function write(User $user, string $event, string $summary, array $details = []): void
    {
        $context = AuditContext::capture($user, $user->hotel_id);

        if ($user->isPlatformOwner() || ! $user->hotel_id) {
            $this->platform->log(
                action: $event,
                summary: $summary,
                hotel: $user->hotel_id ? Hotel::query()->find($user->hotel_id) : null,
                subject: $user,
                details: $details,
                context: $context,
            );

            return;
        }

        $this->hotel->log(
            hotel: (int) $user->hotel_id,
            event: $event,
            summary: $summary,
            subject: $user,
            properties: $details,
            category: HotelAuditEvent::CATEGORY_AUTH,
            subjectDisplay: $user->email,
            context: $context,
        );
    }
}