<?php

namespace App\Http\Controllers\Hotel\Security;

use App\Http\Requests\Hotel\Security\StorePersonnelRequest;
use App\Http\Requests\Hotel\Security\UpdatePersonnelRequest;
use App\Models\HotelSecurityPersonnel;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersonnelController extends SecurityController
{
    public function index(): View
    {
        $hotel = $this->hotel();
        $this->authorize('viewPersonnel', $hotel);

        $personnel = HotelSecurityPersonnel::query()
            ->where('hotel_id', $hotel->id)
            ->with('user')
            ->orderByDesc('id')
            ->get();

        $staffOptions = User::query()
            ->where('hotel_id', $hotel->id)
            ->whereNotIn('id', $personnel->pluck('user_id'))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('hotel.security.personnel.index', [
            'hotel' => $hotel,
            'personnel' => $personnel,
            'roles' => HotelSecurityPersonnel::roles(),
            'staffOptions' => $staffOptions,
        ]);
    }

    public function store(StorePersonnelRequest $request): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('managePersonnel', $hotel);

        $data = $request->validated();
        User::query()->where('hotel_id', $hotel->id)->findOrFail($data['user_id']);

        HotelSecurityPersonnel::query()->create([
            'hotel_id' => $hotel->id,
            'user_id' => $data['user_id'],
            'security_role' => $data['security_role'],
            'status' => HotelSecurityPersonnel::STATUS_ACTIVE,
            'notes' => $data['notes'] ?? null,
            'assigned_by' => auth()->id(),
        ]);

        return redirect()
            ->route('hotel.security.personnel.index')
            ->with('success', __('Security personnel enrolled.'));
    }

    public function update(UpdatePersonnelRequest $request, HotelSecurityPersonnel $securityPersonnel): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('managePersonnel', $hotel);

        $securityPersonnel->update($request->validated());

        return redirect()
            ->route('hotel.security.personnel.index')
            ->with('success', __('Security personnel updated.'));
    }

    public function enrollStaff(Request $request, User $staff): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('managePersonnel', $hotel);
        abort_unless((int) $staff->hotel_id === (int) $hotel->id, 404);

        $data = $request->validate([
            'security_role' => ['required', 'string', 'in:'.implode(',', array_keys(HotelSecurityPersonnel::roles()))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $existing = HotelSecurityPersonnel::query()
            ->where('hotel_id', $hotel->id)
            ->where('user_id', $staff->id)
            ->first();

        if ($existing) {
            $existing->update([
                'security_role' => $data['security_role'],
                'status' => HotelSecurityPersonnel::STATUS_ACTIVE,
                'notes' => $data['notes'] ?? $existing->notes,
            ]);

            return redirect()
                ->route('hotel.staff.show', $staff)
                ->with('success', __('Security enrollment updated.'));
        }

        HotelSecurityPersonnel::query()->create([
            'hotel_id' => $hotel->id,
            'user_id' => $staff->id,
            'security_role' => $data['security_role'],
            'status' => HotelSecurityPersonnel::STATUS_ACTIVE,
            'notes' => $data['notes'] ?? null,
            'assigned_by' => auth()->id(),
        ]);

        return redirect()
            ->route('hotel.staff.show', $staff)
            ->with('success', __('Staff enrolled in Physical Security.'));
    }
}