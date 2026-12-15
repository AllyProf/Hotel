<?php

namespace App\Http\Controllers\Hotel\Security;

use App\Http\Requests\Hotel\Security\ReportIncidentRequest;
use App\Http\Requests\Hotel\Security\UpdateIncidentRequest;
use App\Models\HotelSecurityEvidence;
use App\Models\HotelSecurityIncident;
use App\Models\HotelSecurityPersonnel;
use App\Services\HotelSecurityIncidentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IncidentController extends SecurityController
{
    public function __construct(private HotelSecurityIncidentService $incidents) {}

    public function index(): View
    {
        $hotel = $this->hotel();
        $this->authorize('viewIncidents', $hotel);

        $incidents = HotelSecurityIncident::query()
            ->where('hotel_id', $hotel->id)
            ->with(['reporter', 'assignedPersonnel.user'])
            ->latest('reported_at')
            ->limit(50)
            ->get();

        return view('hotel.security.incidents.index', [
            'hotel' => $hotel,
            'incidents' => $incidents,
        ]);
    }

    public function store(ReportIncidentRequest $request): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('reportIncident', $hotel);

        $incident = $this->incidents->report($hotel, auth()->user(), $request->validated());

        return redirect()
            ->route('hotel.security.incidents.show', $incident)
            ->with('success', __('Incident reported: :no', ['no' => $incident->incident_no]));
    }

    public function show(HotelSecurityIncident $securityIncident): View
    {
        $hotel = $this->hotel();
        $this->authorize('viewIncidents', $hotel);

        $securityIncident->load(['updates.user', 'evidence.uploader', 'assignedPersonnel.user']);
        $investigators = HotelSecurityPersonnel::query()
            ->where('hotel_id', $hotel->id)
            ->where('status', HotelSecurityPersonnel::STATUS_ACTIVE)
            ->with('user')
            ->get();

        return view('hotel.security.incidents.show', [
            'hotel' => $hotel,
            'incident' => $securityIncident,
            'investigators' => $investigators,
            'canManage' => auth()->user()->can('manageIncidents', $hotel),
        ]);
    }

    public function update(UpdateIncidentRequest $request, HotelSecurityIncident $securityIncident): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('manageIncidents', $hotel);

        $data = $request->validated();
        $assignee = isset($data['assigned_personnel_id'])
            ? HotelSecurityPersonnel::query()->where('hotel_id', $hotel->id)->find($data['assigned_personnel_id'])
            : null;

        $this->incidents->update(
            $hotel,
            $securityIncident,
            auth()->user(),
            $data['status'] ?? null,
            $assignee,
            $data['comment'] ?? null,
            $data['resolution_notes'] ?? null,
        );

        return back()->with('success', __('Incident updated.'));
    }

    public function attachEvidence(Request $request, HotelSecurityIncident $securityIncident): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('manageIncidents', $hotel);

        $request->validate([
            'evidence' => ['required', 'file', 'max:10240'],
        ]);

        $this->incidents->attachEvidence($hotel, $securityIncident, auth()->user(), $request->file('evidence'));

        return back()->with('success', __('Evidence uploaded.'));
    }

    public function downloadEvidence(HotelSecurityEvidence $securityEvidence): StreamedResponse
    {
        $hotel = $this->hotel();
        $this->authorize('viewIncidents', $hotel);
        abort_unless((int) $securityEvidence->hotel_id === (int) $hotel->id, 404);

        return Storage::disk('local')->download(
            $securityEvidence->storage_path,
            $securityEvidence->original_name,
        );
    }
}