<?php

namespace App\Http\Controllers\Hotel\Security;

use App\Http\Requests\Hotel\Security\CheckInVisitorRequest;
use App\Models\HotelSecurityVisitor;
use App\Services\HotelSecurityVisitorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class VisitorController extends SecurityController
{
    public function __construct(private HotelSecurityVisitorService $visitors) {}

    public function index(): View
    {
        $hotel = $this->hotel();
        $this->authorize('viewVisitors', $hotel);

        $visitors = HotelSecurityVisitor::query()
            ->where('hotel_id', $hotel->id)
            ->latest('checked_in_at')
            ->limit(80)
            ->get();

        return view('hotel.security.visitors.index', [
            'hotel' => $hotel,
            'visitors' => $visitors,
        ]);
    }

    public function checkIn(CheckInVisitorRequest $request): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('manageVisitors', $hotel);

        $this->visitors->checkIn($hotel, auth()->user(), $request->validated());

        return back()->with('success', __('Visitor checked in.'));
    }

    public function checkOut(HotelSecurityVisitor $securityVisitor): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('manageVisitors', $hotel);

        $this->visitors->checkOut($hotel, $securityVisitor, auth()->user());

        return back()->with('success', __('Visitor checked out.'));
    }
}