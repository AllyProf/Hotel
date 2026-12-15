<?php

namespace App\Http\Controllers\Hotel\Security;

use App\Http\Requests\Hotel\Security\StoreShiftRequest;
use App\Models\HotelSecurityPersonnel;
use App\Models\HotelSecurityShift;
use App\Services\HotelSecurityShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ShiftController extends SecurityController
{
    public function __construct(private HotelSecurityShiftService $shifts) {}

    public function index(): View
    {
        $hotel = $this->hotel();
        $this->authorize('viewShifts', $hotel);

        $shifts = HotelSecurityShift::query()
            ->where('hotel_id', $hotel->id)
            ->with('personnel.user')
            ->orderByDesc('starts_at')
            ->limit(60)
            ->get();

        $activePersonnel = HotelSecurityPersonnel::query()
            ->where('hotel_id', $hotel->id)
            ->where('status', HotelSecurityPersonnel::STATUS_ACTIVE)
            ->with('user')
            ->get();

        $myPersonnel = $activePersonnel->firstWhere('user_id', auth()->id());
        $myShift = $myPersonnel
            ? $shifts->first(fn ($s) => (int) $s->personnel_id === (int) $myPersonnel->id
                && in_array($s->status, [HotelSecurityShift::STATUS_SCHEDULED, HotelSecurityShift::STATUS_ON_DUTY], true))
            : null;

        return view('hotel.security.shifts.index', [
            'hotel' => $hotel,
            'shifts' => $shifts,
            'activePersonnel' => $activePersonnel,
            'myShift' => $myShift,
        ]);
    }

    public function store(StoreShiftRequest $request): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('manageShifts', $hotel);

        $this->shifts->schedule($hotel, auth()->user(), $request->validated());

        return back()->with('success', __('Security shift scheduled.'));
    }

    public function checkIn(HotelSecurityShift $securityShift): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('recordShiftAttendance', $hotel);

        $this->shifts->checkIn($hotel, $securityShift, auth()->user());

        return back()->with('success', __('Checked in to shift.'));
    }

    public function checkOut(HotelSecurityShift $securityShift): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('recordShiftAttendance', $hotel);

        $this->shifts->checkOut($hotel, $securityShift, auth()->user());

        return back()->with('success', __('Checked out from shift.'));
    }
}