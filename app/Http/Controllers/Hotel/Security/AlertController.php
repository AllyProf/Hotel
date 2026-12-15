<?php

namespace App\Http\Controllers\Hotel\Security;

use App\Models\HotelSecurityAlert;
use App\Services\HotelSecurityAlertService;
use App\Services\HotelSecurityDashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AlertController extends SecurityController
{
    public function __construct(
        private HotelSecurityAlertService $alerts,
        private HotelSecurityDashboardService $dashboard,
    ) {}

    public function index(): View
    {
        $hotel = $this->hotel();
        $this->authorize('viewAlerts', $hotel);

        $alerts = $this->dashboard->alertQuery($hotel)->paginate(30);

        return view('hotel.security.alerts.index', [
            'hotel' => $hotel,
            'alerts' => $alerts,
        ]);
    }

    public function acknowledge(HotelSecurityAlert $securityAlert): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('manageAlerts', $hotel);

        $this->alerts->acknowledge($hotel, $securityAlert, (int) auth()->id());

        return back()->with('success', __('Alert acknowledged.'));
    }

    public function resolve(HotelSecurityAlert $securityAlert): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('manageAlerts', $hotel);

        $this->alerts->resolve($hotel, $securityAlert, (int) auth()->id());

        return back()->with('success', __('Alert resolved.'));
    }
}