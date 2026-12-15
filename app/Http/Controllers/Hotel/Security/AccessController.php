<?php

namespace App\Http\Controllers\Hotel\Security;

use App\Http\Requests\Hotel\Security\LogManualAccessRequest;
use App\Http\Requests\Hotel\Security\StoreAccessCredentialRequest;
use App\Models\HotelSecurityAccessCredential;
use App\Models\HotelSecurityAccessEvent;
use App\Models\HotelSecurityPersonnel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccessController extends SecurityController
{
    public function index(): View
    {
        $hotel = $this->hotel();
        $this->authorize('viewAccess', $hotel);

        $credentials = HotelSecurityAccessCredential::query()
            ->where('hotel_id', $hotel->id)
            ->with(['personnel.user', 'visitor'])
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $events = HotelSecurityAccessEvent::query()
            ->where('hotel_id', $hotel->id)
            ->with(['device', 'personnel.user', 'visitor'])
            ->latest('occurred_at')
            ->limit(50)
            ->get();

        $personnel = HotelSecurityPersonnel::query()
            ->where('hotel_id', $hotel->id)
            ->where('status', HotelSecurityPersonnel::STATUS_ACTIVE)
            ->with('user')
            ->get();

        return view('hotel.security.access.index', [
            'hotel' => $hotel,
            'credentials' => $credentials,
            'events' => $events,
            'personnel' => $personnel,
        ]);
    }

    public function storeCredential(StoreAccessCredentialRequest $request): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('manageAccess', $hotel);

        $data = $request->validated();
        $code = trim($data['credential_code']);
        $hash = hash('sha256', $code);

        if (HotelSecurityAccessCredential::query()
            ->where('hotel_id', $hotel->id)
            ->where('credential_hash', $hash)
            ->exists()) {
            return back()->withErrors(['credential_code' => __('This credential is already registered.')]);
        }

        if (! empty($data['personnel_id'])) {
            HotelSecurityPersonnel::query()
                ->where('hotel_id', $hotel->id)
                ->findOrFail($data['personnel_id']);
        }

        HotelSecurityAccessCredential::query()->create([
            'hotel_id' => $hotel->id,
            'personnel_id' => $data['personnel_id'] ?? null,
            'visitor_id' => null,
            'credential_hash' => $hash,
            'credential_last4' => substr($code, -4),
            'valid_from' => $data['valid_from'] ?? now(),
            'valid_until' => $data['valid_until'] ?? null,
            'status' => 'active',
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', __('Access credential created (code stored as hash only).'));
    }

    public function revokeCredential(HotelSecurityAccessCredential $securityCredential): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('manageAccess', $hotel);

        $securityCredential->update(['status' => 'revoked']);

        return back()->with('success', __('Credential revoked.'));
    }

    public function logManual(LogManualAccessRequest $request): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('manageAccess', $hotel);

        $data = $request->validated();

        DB::transaction(function () use ($hotel, $data) {
            HotelSecurityAccessEvent::query()->create([
                'hotel_id' => $hotel->id,
                'device_id' => $data['device_id'] ?? null,
                'personnel_id' => $data['personnel_id'] ?? null,
                'visitor_id' => $data['visitor_id'] ?? null,
                'credential_last4' => $data['credential_last4'] ?? null,
                'access_point' => $data['access_point'],
                'event_type' => $data['event_type'],
                'decision' => $data['decision'],
                'detail' => $data['detail'] ?? null,
                'occurred_at' => $data['occurred_at'] ?? now(),
                'recorded_by' => auth()->id(),
            ]);
        });

        return back()->with('success', __('Manual access event logged.'));
    }
}