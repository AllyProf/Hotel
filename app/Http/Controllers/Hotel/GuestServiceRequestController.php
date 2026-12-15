<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Controller;
use App\Models\HotelGuestServiceRequest;
use App\Services\Pms\GuestServiceRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GuestServiceRequestController extends Controller
{
    public function __construct(
        private GuestServiceRequestService $guestServices,
    ) {}

    public function index(Request $request): View
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        $filter = in_array($request->input('filter'), ['open', 'done', 'all'], true)
            ? (string) $request->input('filter')
            : 'open';

        return view('hotel.pms.guest-services.index', [
            'hotel' => $hotel,
            'filter' => $filter,
            'requests' => $this->guestServices->listForHotel($hotel, $filter),
            'openCount' => $this->guestServices->openCount($hotel),
            'staffOptions' => $this->guestServices->staffOptions($hotel),
            'roomUnits' => $this->guestServices->roomUnitOptions($hotel),
            'types' => config('hotel_guest_services.request_types', []),
            'priorities' => config('hotel_guest_services.priorities', []),
            'statuses' => config('hotel_guest_services.statuses', []),
            'departments' => config('hotel_guest_services.departments', []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->hasAnyPermission(['pms.guest_services', 'pms.manage']), 403);

        $hotel = auth()->user()->hotel()->firstOrFail();

        $typeKeys = array_keys(config('hotel_guest_services.request_types', []));
        $priorityKeys = array_keys(config('hotel_guest_services.priorities', []));

        $data = $request->validate([
            'request_type' => ['required', 'string', Rule::in($typeKeys)],
            'priority' => ['required', 'string', Rule::in($priorityKeys)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'hotel_room_unit_id' => ['nullable', 'integer'],
            'room_no' => ['nullable', 'string', 'max:64'],
            'department' => ['nullable', 'string', 'max:64'],
            'due_at' => ['nullable', 'date'],
        ]);

        $this->guestServices->create($hotel, $data);

        return redirect()
            ->route('hotel.guest-services.index', ['filter' => 'open'])
            ->with('success', 'Guest service request logged.');
    }

    public function assign(Request $request, HotelGuestServiceRequest $guestServiceRequest): RedirectResponse
    {
        abort_unless(auth()->user()->hasAnyPermission(['pms.guest_services', 'pms.manage']), 403);

        $hotel = auth()->user()->hotel()->firstOrFail();

        $data = $request->validate([
            'assigned_to' => ['nullable', 'integer'],
        ]);

        abort_unless((int) $guestServiceRequest->hotel_id === (int) $hotel->id, 404);

        try {
            $this->guestServices->assign(
                $hotel,
                $guestServiceRequest,
                $request->filled('assigned_to') ? (int) $data['assigned_to'] : null,
            );
        } catch (\InvalidArgumentException $e) {
            return back()->with('warning', $e->getMessage());
        }

        return back()->with('success', 'Request updated.');
    }

    public function complete(Request $request, HotelGuestServiceRequest $guestServiceRequest): RedirectResponse
    {
        abort_unless(auth()->user()->hasAnyPermission(['pms.guest_services', 'pms.manage']), 403);

        $hotel = auth()->user()->hotel()->firstOrFail();

        $data = $request->validate([
            'completion_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        abort_unless((int) $guestServiceRequest->hotel_id === (int) $hotel->id, 404);

        try {
            $this->guestServices->complete($hotel, $guestServiceRequest, $data['completion_notes'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return back()->with('warning', $e->getMessage());
        }

        return back()->with('success', 'Request completed.');
    }
}