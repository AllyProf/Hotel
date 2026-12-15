<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Controller;
use App\Services\HotelLogService;
use App\Services\NightAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NightAuditController extends Controller
{
    public function __construct(
        private NightAuditService $nightAudit,
        private HotelLogService $logs,
    ) {}

    public function index(): View
    {
        $hotel = auth()->user()->hotel()->with('plan')->firstOrFail();
        $workspace = $this->nightAudit->workspace($hotel);

        return view('hotel.pms.night-audit.index', [
            'hotel' => $hotel,
            'workspace' => $workspace,
        ]);
    }

    public function markNoShows(Request $request): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->with('plan')->firstOrFail();
        $ids = $request->input('reservation_ids');
        $ids = is_array($ids) ? array_map('intval', $ids) : null;

        $count = $this->nightAudit->markNoShows($hotel, $ids, auth()->user());

        $this->logs->record($hotel, [
            'action_type' => 'Night Audit No-Shows',
            'details' => "Marked {$count} reservation(s) as no-show.",
        ]);

        return redirect()
            ->route('hotel.night-audit.index')
            ->with('success', __('Marked :count booking(s) as no-show.', ['count' => $count]));
    }

    public function close(Request $request): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->with('plan')->firstOrFail();
        $force = $request->boolean('force');

        $day = $this->nightAudit->closeDay($hotel, auth()->user(), $force);

        $dateLabel = optional($day->business_date)->format('d M Y');
        $this->logs->record($hotel, [
            'action_type' => 'Night Audit Closed',
            'category' => 'front_office',
            'details' => "Closed business day {$dateLabel}. Room revenue {$day->room_revenue}, folio charges {$day->folio_charges}, payments {$day->payments_collected}".($force ? ' (forced).' : '.'),
        ]);

        return redirect()
            ->route('hotel.night-audit.index')
            ->with('success', __('Business day :date closed. Next day is now open.', [
                'date' => $dateLabel,
            ]));
    }
}
