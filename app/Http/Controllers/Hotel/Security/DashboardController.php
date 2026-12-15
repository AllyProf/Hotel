<?php

namespace App\Http\Controllers\Hotel\Security;

use App\Services\HotelSecurityDashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends SecurityController
{
    public function __construct(private HotelSecurityDashboardService $dashboard) {}

    public function index(): View
    {
        $hotel = $this->hotel();
        $this->authorize('viewDashboard', $hotel);

        return view('hotel.security.dashboard', [
            'hotel' => $hotel,
            'data' => $this->dashboard->data($hotel),
        ]);
    }

    public function alertsPoll(Request $request): JsonResponse
    {
        $hotel = $this->hotel();
        $this->authorize('viewDashboard', $hotel);

        $afterId = max(0, (int) $request->query('after_id', 0));
        $alerts = $this->dashboard->alertsAfter($hotel, $afterId);

        return response()->json([
            'alerts' => $alerts->map(fn ($alert) => [
                'id' => $alert->id,
                'title' => $alert->title,
                'message' => $alert->message,
                'severity' => $alert->severity,
                'status' => $alert->status,
                'occurred_at' => optional($alert->occurred_at)->toIso8601String(),
            ]),
        ]);
    }
}