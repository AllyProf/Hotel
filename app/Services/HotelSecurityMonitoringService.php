<?php

namespace App\Services;

use App\Models\Hotel;
use App\Models\HotelSecurityPersonnel;
use App\Models\HotelSecurityShift;

class HotelSecurityMonitoringService
{
    public function __construct(
        private HotelSecurityPatrolService $patrols,
        private HotelSecurityDeviceIntegrationService $devices,
        private HotelSecurityAlertService $alerts,
    ) {}

    public function runForHotel(Hotel $hotel): int
    {
        $created = $this->patrols->monitor($hotel) + $this->devices->monitor($hotel);
        $missedShifts = HotelSecurityShift::query()
            ->where('hotel_id', $hotel->id)
            ->where('status', HotelSecurityShift::STATUS_SCHEDULED)
            ->where('starts_at', '<=', now()->subMinutes(15))
            ->with('personnel.user')
            ->get();

        foreach ($missedShifts as $shift) {
            $shift->update(['status' => HotelSecurityShift::STATUS_MISSED]);
            $name = $shift->personnel?->user?->name ?? __('Assigned guard');
            $alert = $this->alerts->create($hotel, [
                'alert_key' => 'missed-shift:'.$shift->id,
                'alert_type' => 'missed_shift',
                'severity' => 'high',
                'title' => __('Guard shift check-in missed'),
                'message' => __(':guard did not check in for the scheduled shift.', ['guard' => $name]),
                'occurred_at' => $shift->starts_at->copy()->addMinutes(15),
                'details' => ['shift_id' => $shift->id],
            ]);
            $created += (int) $alert->wasRecentlyCreated;
        }

        return $created;
    }
}
