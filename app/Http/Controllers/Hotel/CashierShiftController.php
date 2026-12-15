<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Controller;
use App\Services\CashierShiftService;
use App\Services\HotelLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashierShiftController extends Controller
{
    public function __construct(
        private CashierShiftService $shifts,
        private HotelLogService $logs,
    ) {}

    public function index(): View
    {
        $hotel = auth()->user()->hotel()->with('plan')->firstOrFail();
        $workspace = $this->shifts->workspace($hotel);

        return view('hotel.pms.cashier-shifts.index', [
            'hotel' => $hotel,
            'workspace' => $workspace,
        ]);
    }

    public function open(Request $request): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->with('plan')->firstOrFail();
        $validated = $request->validate([
            'opening_float' => ['nullable', 'numeric', 'min:0'],
            'opening_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $shift = $this->shifts->openShift(
            $hotel,
            auth()->user(),
            (float) ($validated['opening_float'] ?? 0),
            $validated['opening_notes'] ?? null,
        );

        $this->logs->record($hotel, [
            'action_type' => 'Cashier Shift Opened',
            'details' => 'Opened front desk shift #'.$shift->id.' with float '.$shift->opening_float.'.',
        ]);

        return redirect()
            ->route('hotel.cashier-shifts.index')
            ->with('success', __('Cashier shift opened.'));
    }

    public function close(Request $request): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->with('plan')->firstOrFail();
        $validated = $request->validate([
            'closing_cash_counted' => ['required', 'numeric', 'min:0'],
            'closing_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $shift = $this->shifts->closeShift(
            $hotel,
            auth()->user(),
            (float) $validated['closing_cash_counted'],
            $validated['closing_notes'] ?? null,
        );

        $this->logs->record($hotel, [
            'action_type' => 'Cashier Shift Closed',
            'details' => 'Closed shift #'.$shift->id.'. Expected cash '.$shift->expected_cash.', counted '.$shift->closing_cash_counted.', variance '.$shift->cash_variance.'.',
        ]);

        return redirect()
            ->route('hotel.cashier-shifts.index')
            ->with('success', __('Cashier shift closed. Cash variance: :v', [
                'v' => number_format((float) $shift->cash_variance, 2),
            ]));
    }
}
