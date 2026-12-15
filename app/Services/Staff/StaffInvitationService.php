<?php

namespace App\Services\Staff;

use App\Models\Hotel;
use App\Models\User;
use App\Notifications\StaffInvitationNotification;
use App\Services\Auth\HotelAccessPolicyService;
use App\Services\Auth\SessionInvalidationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Throwable;

class StaffInvitationService
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REVOKED = 'revoked';

    public const STATUS_EXPIRED = 'expired';

    public function __construct(
        private HotelAccessPolicyService $accessPolicy,
        private SessionInvalidationService $sessions,
    ) {}

    public function send(User $staff, Hotel $hotel): void
    {
        $config = $this->accessPolicy->invitationConfig($hotel);
        $token = Password::broker()->createToken($staff);

        $staff->forceFill([
            'invited_at' => $staff->invited_at ?? now(),
            'invitation_sent_at' => now(),
            'invitation_expires_at' => now()->addMinutes($config['ttl_minutes']),
            'invitation_delivery_status' => self::STATUS_PENDING,
            'invitation_delivery_error' => null,
            'invitation_revoked_at' => null,
            'account_status' => User::STATUS_PENDING_ACTIVATION,
            'is_active' => false,
        ])->save();

        try {
            $staff->notify(new StaffInvitationNotification($token, $hotel->name));
            $staff->forceFill(['invitation_delivery_status' => self::STATUS_SENT])->save();
        } catch (Throwable $e) {
            $staff->forceFill([
                'invitation_delivery_status' => self::STATUS_FAILED,
                'invitation_delivery_error' => $e->getMessage(),
            ])->save();
        }
    }

    public function resend(User $staff, Hotel $hotel): void
    {
        $config = $this->accessPolicy->invitationConfig($hotel);
        abort_if($staff->invitation_revoked_at !== null, 422, __('This invitation was revoked.'));
        abort_if($staff->invitation_accepted_at !== null, 422, __('This invitation was already accepted.'));
        abort_if(
            $staff->account_status !== User::STATUS_PENDING_ACTIVATION,
            422,
            __('Only pending accounts can receive an invitation.'),
        );
        abort_if(
            (int) $staff->invitation_resend_count >= $config['max_resends'],
            422,
            __('Maximum invitation resends reached.'),
        );

        $staff->invitation_resend_count = ((int) $staff->invitation_resend_count) + 1;
        $staff->save();

        $this->send($staff, $hotel);
    }

    public function revoke(User $staff, Hotel $hotel): void
    {
        DB::transaction(function () use ($staff): void {
            $staff->forceFill([
                'account_status' => User::STATUS_INACTIVE,
                'is_active' => false,
                'invitation_revoked_at' => now(),
                'invitation_delivery_status' => self::STATUS_REVOKED,
                'invitation_delivery_error' => null,
            ])->save();

            DB::table('password_reset_tokens')->where('email', $staff->email)->delete();
        });

        $this->sessions->invalidateUser($staff);
    }

    public function expireOverdue(?Hotel $hotel = null): int
    {
        $query = User::query()
            ->where('account_status', User::STATUS_PENDING_ACTIVATION)
            ->whereNull('invitation_revoked_at')
            ->whereNull('invitation_accepted_at')
            ->whereNotNull('invitation_expires_at')
            ->where('invitation_expires_at', '<', now())
            ->where(function ($q) {
                $q->whereNull('invitation_delivery_status')
                    ->orWhereNotIn('invitation_delivery_status', [self::STATUS_EXPIRED, self::STATUS_ACCEPTED, self::STATUS_REVOKED]);
            });

        if ($hotel) {
            $query->where('hotel_id', $hotel->id);
        }

        return $query->update([
            'invitation_delivery_status' => self::STATUS_EXPIRED,
        ]);
    }

    public function isInviteUsable(User $user): bool
    {
        if ($user->account_status !== User::STATUS_PENDING_ACTIVATION) {
            return false;
        }
        if ($user->invitation_revoked_at !== null) {
            return false;
        }
        if ($user->invitation_expires_at && $user->invitation_expires_at->isPast()) {
            return false;
        }

        return true;
    }
}