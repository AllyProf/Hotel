<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Concerns\AuthorizesHotelOwned;
use App\Http\Controllers\Controller;
use App\Models\HotelItTicket;
use App\Services\It\ItTicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ItTicketController extends Controller
{
    use AuthorizesHotelOwned;

    public function __construct(private ItTicketService $tickets) {}

    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasAnyPermission(['it.tickets.view', 'it.tickets.manage']), 403);
        $hotel = $this->currentHotel();
        $status = (string) $request->input('status', 'open');

        return view('hotel.it.tickets.index', [
            'hotel' => $hotel,
            'tickets' => $this->tickets->list($hotel, $status === 'all' ? null : $status),
            'status' => $status,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->hasAnyPermission(['it.tickets.view', 'it.tickets.manage']), 403);
        $hotel = $this->currentHotel();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category' => ['nullable', 'string', 'max:48'],
            'priority' => ['nullable', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'device_label' => ['nullable', 'string', 'max:128'],
        ]);

        $this->tickets->create($hotel, $data, auth()->user());

        return back()->with('success', 'IT ticket logged.');
    }

    public function resolve(Request $request, HotelItTicket $ticket): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('it.tickets.manage'), 403);
        $hotel = $this->currentHotel();
        $this->assertOwns($ticket, $hotel);
        $data = $request->validate(['resolution_notes' => ['nullable', 'string', 'max:2000']]);
        $this->tickets->resolve($hotel, $ticket, $data['resolution_notes'] ?? null);

        return back()->with('success', 'Ticket resolved.');
    }
}