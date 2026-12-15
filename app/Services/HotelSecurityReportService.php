<?php

namespace App\Services;

use App\Models\Hotel;
use App\Models\HotelSecurityAccessEvent;
use App\Models\HotelSecurityIncident;
use App\Models\HotelSecurityPatrol;
use App\Models\HotelSecurityVisitor;
use Carbon\Carbon;

class HotelSecurityReportService
{
    /** @return array<string, mixed> */
    public function summarize(Hotel $hotel, Carbon $from, Carbon $to): array
    {
        $incidentBase = HotelSecurityIncident::query()
            ->where('hotel_id', $hotel->id)
            ->whereBetween('occurred_at', [$from, $to]);

        return [
            'from' => $from,
            'to' => $to,
            'incidentsTotal' => (clone $incidentBase)->count(),
            'incidentsBySeverity' => (clone $incidentBase)
                ->selectRaw('severity, COUNT(*) AS total')
                ->groupBy('severity')
                ->pluck('total', 'severity'),
            'incidentsByStatus' => (clone $incidentBase)
                ->selectRaw('status, COUNT(*) AS total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'accessEvents' => HotelSecurityAccessEvent::query()
                ->where('hotel_id', $hotel->id)
                ->whereBetween('occurred_at', [$from, $to])
                ->count(),
            'accessDenied' => HotelSecurityAccessEvent::query()
                ->where('hotel_id', $hotel->id)
                ->where('decision', 'denied')
                ->whereBetween('occurred_at', [$from, $to])
                ->count(),
            'visitorsCheckedIn' => HotelSecurityVisitor::query()
                ->where('hotel_id', $hotel->id)
                ->whereBetween('checked_in_at', [$from, $to])
                ->count(),
            'patrolsScheduled' => HotelSecurityPatrol::query()
                ->where('hotel_id', $hotel->id)
                ->whereBetween('starts_at', [$from, $to])
                ->count(),
            'patrolsCompleted' => HotelSecurityPatrol::query()
                ->where('hotel_id', $hotel->id)
                ->where('status', HotelSecurityPatrol::STATUS_COMPLETED)
                ->whereBetween('starts_at', [$from, $to])
                ->count(),
        ];
    }
}
