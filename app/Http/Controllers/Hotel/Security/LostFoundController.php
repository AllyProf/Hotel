<?php

namespace App\Http\Controllers\Hotel\Security;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Physical Security entry point for Lost & Found.
 * All records live in the shared HotelLostFoundItem register (PMS / HK / Security).
 */
class LostFoundController extends SecurityController
{
    public function index(Request $request): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('viewLostFound', $hotel);

        return redirect()->route('hotel.lost-found.index', array_filter([
            'filter' => $request->input('filter'),
            'from' => 'security',
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('manageLostFound', $this->hotel());

        return redirect()
            ->route('hotel.lost-found.index', ['from' => 'security'])
            ->with('info', __('Use the shared Lost & Found register to log items.'));
    }

    public function update(Request $request, int $item): RedirectResponse
    {
        $this->authorize('manageLostFound', $this->hotel());

        return redirect()->route('hotel.lost-found.index', [
            'filter' => $request->input('filter', 'open'),
            'from' => 'security',
        ]);
    }
}
