<?php

namespace App\Services;

use App\Auditing\HotelAuditLogger;
use App\Models\Hotel;
use App\Models\HotelAuditEvent;
use App\Models\HotelSecurityPersonnel;
use App\Models\HotelSecurityShift;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class HotelSecurityShiftService
{
    public function __construct(private HotelAuditLogger $audit) {}

    /** @param  array<string, mixed>  $data */
    public function schedule(Hotel $hotel, User $actor, array $data): HotelSecurityShift
    {
        $personnel = HotelSecurityPersonnel::query()
            ->where('hotel_id', $hotel->id)
            ->whereKey($data['personnel_id'])
            ->where('status', HotelSecurityPersonnel::STATUS_ACTIVE)
            ->firstOrFail();

        $overlap = HotelSecurityShift::query()
            ->where('hotel_id', $hotel->id)
            ->where('personnel_id', $personnel->id)
            ->whereNotIn('status', [HotelSecurityShift::STATUS_CANCELLED, HotelSecurityShift::STATUS_MISSED])
            ->where('starts_at', '<', $data['ends_at'])
            ->where('ends_at', '>', $data['starts_at'])
            ->exists();
        if ($overlap) {
            throw ValidationException::withMessages([
                'starts_at' => __('This guard already has a shift during that period.'),
            ]);
        }

        $shift = HotelSecurityShift::query()->create(array_merge($data, [
            'hotel_id' => $hotel->id,
            'status' => HotelSecurityShift::STATUS_SCHEDULED,
            'created_by' => $actor->id,
        ]));
        $this->audit->log(
            $hotel,
            'security.shift.scheduled',
            'Security shift scheduled.',
            $shift,
            ['personnel_id' => $personnel->id],
            HotelAuditEvent::CATEGORY_SECURITY,
            $personnel->user?->name,
        );

        return $shift;
    }

    public function checkIn(Hotel $hotel, HotelSecurityShift $shift, User $actor): HotelSecurityShift
    {
        $personnel = $shift->personnel;
        abort_unless((int) $shift->hotel_id === (int) $hotel->id, 404);
        abort_unless($personnel && (int) $personnel->user_id === (int) $actor->id, 403);
        if ($shift->status !== HotelSecurityShift::STATUS_SCHEDULED) {
            throw ValidationException::withMessages(['shift' => __('This shift is not awaiting check-in.')]);
        }
        if ($shift->starts_at->isFuture()) {
            throw ValidationException::withMessages(['shift' => __('You can check in up to one hour before the shift starts.')]);
        }
        if ($shift->ends_at->isPast()) {
            throw ValidationException::withMessages(['shift' => __('This shift has already ended.')]);
        }

        $shift->update([
            'status' => HotelSecurityShift::STATUS_ON_DUTY,
            'checked_in_at' => now(),
        ]);
        $this->audit->log(
            $hotel,
            'security.shift.checked_in',
            'Security shift check-in recorded.',
            $shift,
            ['personnel_id' => $personnel->id],
            HotelAuditEvent::CATEGORY_SECURITY,
            $personnel->user?->name,
        );

        return $shift->refresh();
    }

    public function checkOut(Hotel $hotel, HotelSecurityShift $shift, User $actor): HotelSecurityShift
    {
        $personnel = $shift->personnel;
        abort_unless((int) $shift->hotel_id === (int) $hotel->id, 404);
        abort_unless($personnel && (int) $personnel->user_id === (int) $actor->id, 403);
        if ($shift->status !== HotelSecurityShift::STATUS_ON_DUTY) {
            throw ValidationException::withMessages(['shift' => __('Only an on-duty guard can check out.')]);
        }

        $shift->update([
            'status' => HotelSecurityShift::STATUS_COMPLETED,
            'checked_out_at' => now(),
        ]);
        $this->audit->log(
            $hotel,
            'security.shift.checked_out',
            'Security shift check-out recorded.',
            $shift,
            ['personnel_id' => $personnel->id],
            HotelAuditEvent::CATEGORY_SECURITY,
            $personnel->user?->name,
        );

        return $shift->refresh();
    }
}
