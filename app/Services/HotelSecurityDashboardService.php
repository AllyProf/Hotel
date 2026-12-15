<?php

namespace App\Services;

use App\Models\Hotel;
use App\Models\HotelAuditEvent;
use App\Models\HotelSecurityAlert;
use App\Models\HotelSecurityDevice;
use App\Models\HotelSecurityIncident;
use App\Models\HotelSecurityPatrol;
use App\Models\HotelSecurityShift;
use App\Models\HotelSecurityVisitor;
use Illuminate\Database\Eloquent\Builder;

class HotelSecurityDashboardService
{
    public function __construct(private HotelSecurityMonitoringService $monitoring) {}

    /** @return array<string, mixed> */
    public function data(Hotel $hotel): array
    {
        $this->monitoring->runForHotel($hotel);
        $activePatrols = HotelSecurityPatrol::query()
            ->where('hotel_id', $hotel->id)
            ->whereIn('status', [HotelSecurityPatrol::STATUS_SCHEDULED, HotelSecurityPatrol::STATUS_IN_PROGRESS])
            ->withCount(['checkpoints', 'visits'])
            ->orderBy('starts_at')
            ->limit(8)
            ->get();

        return [
            'activeIncidents' => HotelSecurityIncident::query()
                ->where('hotel_id', $hotel->id)
                ->whereIn('status', [HotelSecurityIncident::STATUS_OPEN, HotelSecurityIncident::STATUS_INVESTIGATING])
                ->count(),
            'guardsOnDuty' => HotelSecurityShift::query()
                ->where('hotel_id', $hotel->id)
                ->where('status', HotelSecurityShift::STATUS_ON_DUTY)
                ->count(),
            'cameraOnline' => HotelSecurityDevice::query()
                ->where('hotel_id', $hotel->id)
                ->where('device_type', 'camera')
                ->where('is_active', true)
                ->where('connection_status', HotelSecurityDevice::STATUS_ONLINE)
                ->count(),
            'cameraTotal' => HotelSecurityDevice::query()
                ->where('hotel_id', $hotel->id)
                ->where('device_type', 'camera')
                ->where('is_active', true)
                ->count(),
            'visitorsInside' => HotelSecurityVisitor::query()
                ->where('hotel_id', $hotel->id)
                ->where('status', HotelSecurityVisitor::STATUS_INSIDE)
                ->count(),
            'activeAlerts' => HotelSecurityAlert::query()
                ->where('hotel_id', $hotel->id)
                ->whereIn('status', [HotelSecurityAlert::STATUS_OPEN, HotelSecurityAlert::STATUS_ACKNOWLEDGED])
                ->count(),
            'patrols' => $activePatrols,
            'recentAlerts' => HotelSecurityAlert::query()
                ->where('hotel_id', $hotel->id)
                ->latest('occurred_at')
                ->limit(8)
                ->get(),
            'recentActivities' => HotelAuditEvent::query()
                ->where('hotel_id', $hotel->id)
                ->where('event', 'like', 'security.%')
                ->latest('occurred_at')
                ->limit(10)
                ->get(),
        ];
    }

    public function alertsAfter(Hotel $hotel, int $afterId): \Illuminate\Database\Eloquent\Collection
    {
        return HotelSecurityAlert::query()
            ->where('hotel_id', $hotel->id)
            ->where('id', '>', $afterId)
            ->latest('id')
            ->limit(30)
            ->get();
    }

    public function alertQuery(Hotel $hotel): Builder
    {
        return HotelSecurityAlert::query()
            ->where('hotel_id', $hotel->id)
            ->latest('occurred_at');
    }
}
