<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Concerns\AuthorizesHotelOwned;
use App\Http\Controllers\Controller;
use App\Models\HotelCrmLead;
use App\Services\Crm\CrmLeadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CrmLeadController extends Controller
{
    use AuthorizesHotelOwned;

    public function __construct(private CrmLeadService $crm) {}

    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasAnyPermission(['crm.view', 'crm.manage']), 403);
        $hotel = $this->currentHotel();
        $status = (string) $request->input('status', 'all');

        return view('hotel.crm.index', [
            'hotel' => $hotel,
            'leads' => $this->crm->list($hotel, $status),
            'status' => $status,
            'staffOptions' => $hotel->users()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('crm.manage'), 403);
        $hotel = $this->currentHotel();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'organization' => ['nullable', 'string', 'max:128'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:64'],
            'lead_type' => ['nullable', 'string', 'max:48'],
            'source' => ['nullable', 'string', 'max:64'],
            'estimated_value' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->crm->create($hotel, $data, auth()->user());

        return back()->with('success', 'Lead created.');
    }

    public function update(Request $request, HotelCrmLead $lead): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('crm.manage'), 403);
        $hotel = $this->currentHotel();
        $this->assertOwns($lead, $hotel);
        $data = $request->validate([
            'status' => ['nullable', Rule::in(['new', 'contacted', 'qualified', 'won', 'lost'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $this->crm->update($hotel, $lead, $data);

        return back()->with('success', 'Lead updated.');
    }
}