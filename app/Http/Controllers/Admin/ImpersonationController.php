<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hotel;
use App\Models\User;
use App\Services\PlatformActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    public function __construct(private PlatformActivityLogger $activity) {}

    public function impersonate(Hotel $hotel): RedirectResponse
    {
        $admin = $hotel->users()
            ->where('role', User::ROLE_HOTEL_ADMIN)
            ->first();

        if (! $admin) {
            return redirect()
                ->back()
                ->with('error', 'No hotel admin account found for this hotel.');
        }

        session(['impersonate_original_user' => Auth::id()]);
        Auth::login($admin);
        request()->session()->regenerate();

        $this->activity->log('hotel.impersonated', 'Impersonated hotel '.$hotel->name, $hotel, $hotel, [
            'hotel_admin_user_id' => $admin->id,
        ]);

        return redirect()
            ->route('hotel.dashboard')
            ->with('success', "You are now viewing as {$hotel->name}.");
    }

    public function stopImpersonating(): RedirectResponse
    {
        $platformOwnerId = session('impersonate_original_user');

        if ($platformOwnerId) {
            $hotel = Auth::user()?->hotel;
            $hotelName = $hotel?->name ?? 'Hotel';
            $owner = User::find($platformOwnerId);

            session()->forget('impersonate_original_user');

            if ($owner) {
                Auth::login($owner);
                request()->session()->regenerate();
                $this->activity->log(
                    'hotel.impersonation_stopped',
                    'Stopped impersonating '.$hotelName,
                    $hotel,
                    $hotel,
                );
            }

            return redirect()
                ->route('admin.hotels.index')
                ->with('success', "Stopped impersonating {$hotelName}. Welcome back.");
        }

        return redirect()->route('dashboard');
    }
}
