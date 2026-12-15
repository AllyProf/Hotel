<?php

namespace App\Http\Controllers\Hotel\Security;

use App\Http\Requests\Hotel\Security\ScanCheckpointRequest;
use App\Http\Requests\Hotel\Security\StoreCheckpointRequest;
use App\Http\Requests\Hotel\Security\StorePatrolRequest;
use App\Models\HotelSecurityCheckpoint;
use App\Models\HotelSecurityPatrol;
use App\Models\HotelSecurityPersonnel;
use App\Services\HotelSecurityPatrolService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PatrolController extends SecurityController
{
    public function __construct(private HotelSecurityPatrolService $patrols) {}

    public function index(): View
    {
        $hotel = $this->hotel();
        $this->authorize('viewPatrols', $hotel);

        $checkpoints = HotelSecurityCheckpoint::query()
            ->where('hotel_id', $hotel->id)
            ->orderBy('name')
            ->get();

        $patrols = HotelSecurityPatrol::query()
            ->where('hotel_id', $hotel->id)
            ->with(['assignedPersonnel.user', 'checkpoints'])
            ->latest('starts_at')
            ->limit(40)
            ->get();

        $personnel = HotelSecurityPersonnel::query()
            ->where('hotel_id', $hotel->id)
            ->where('status', HotelSecurityPersonnel::STATUS_ACTIVE)
            ->with('user')
            ->get();

        $myPersonnel = $personnel->firstWhere('user_id', auth()->id());

        return view('hotel.security.patrols.index', [
            'hotel' => $hotel,
            'checkpoints' => $checkpoints,
            'patrols' => $patrols,
            'personnel' => $personnel,
            'myPersonnel' => $myPersonnel,
        ]);
    }

    public function storeCheckpoint(StoreCheckpointRequest $request): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('managePatrols', $hotel);

        HotelSecurityCheckpoint::query()->create(array_merge($request->validated(), [
            'hotel_id' => $hotel->id,
            'is_active' => true,
            'created_by' => auth()->id(),
        ]));

        return back()->with('success', __('Checkpoint created.'));
    }

    public function storePatrol(StorePatrolRequest $request): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('managePatrols', $hotel);

        $data = $request->validated();
        $personnel = HotelSecurityPersonnel::query()
            ->where('hotel_id', $hotel->id)
            ->findOrFail($data['assigned_personnel_id']);

        $checkpoints = HotelSecurityCheckpoint::query()
            ->where('hotel_id', $hotel->id)
            ->whereIn('id', $data['checkpoint_ids'])
            ->where('is_active', true)
            ->get();

        $route = [];
        foreach (array_values($data['checkpoint_ids']) as $index => $checkpointId) {
            $checkpoint = $checkpoints->firstWhere('id', (int) $checkpointId);
            if (! $checkpoint) {
                continue;
            }
            $route[] = [
                'checkpoint' => $checkpoint,
                'offset_minutes' => (int) ($data['offset_minutes'][$index] ?? 0),
                'grace_minutes' => (int) ($data['grace_minutes'][$index] ?? 5),
            ];
        }

        $this->patrols->schedule(
            $hotel,
            $personnel,
            $data['name'],
            Carbon::parse($data['starts_at']),
            Carbon::parse($data['ends_at']),
            $route,
            $data['notes'] ?? null,
            auth()->user(),
        );

        return back()->with('success', __('Patrol scheduled.'));
    }

    public function scan(ScanCheckpointRequest $request): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('scanPatrol', $hotel);

        $data = $request->validated();
        $checkpoint = HotelSecurityCheckpoint::query()
            ->where('hotel_id', $hotel->id)
            ->where('public_id', $data['checkpoint_public_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $personnel = HotelSecurityPersonnel::query()
            ->where('hotel_id', $hotel->id)
            ->where('user_id', auth()->id())
            ->where('status', HotelSecurityPersonnel::STATUS_ACTIVE)
            ->firstOrFail();

        $this->patrols->scanCheckpoint($hotel, $checkpoint, $personnel, auth()->user(), $data['notes'] ?? null);

        return back()->with('success', __('Checkpoint scanned.'));
    }

    public function checkpointQr(HotelSecurityCheckpoint $securityCheckpoint): Response
    {
        $hotel = $this->hotel();
        $this->authorize('managePatrols', $hotel);

        $scanUrl = route('hotel.security.patrols.scan-page', ['token' => $securityCheckpoint->public_id]);
        $svg = $this->minimalQrSvg($scanUrl);

        return response($svg, 200, ['Content-Type' => 'image/svg+xml']);
    }

    public function scanPage(string $token): View
    {
        $hotel = $this->hotel();
        $this->authorize('scanPatrol', $hotel);

        $checkpoint = HotelSecurityCheckpoint::query()
            ->where('hotel_id', $hotel->id)
            ->where('public_id', $token)
            ->firstOrFail();

        return view('hotel.security.patrols.scan', [
            'hotel' => $hotel,
            'checkpoint' => $checkpoint,
        ]);
    }

    private function minimalQrSvg(string $data): string
    {
        $encoded = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        $label = htmlspecialchars(__('Scan patrol checkpoint'), ENT_QUOTES, 'UTF-8');

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="220" height="260" viewBox="0 0 220 260">
  <rect width="220" height="220" fill="#fff" stroke="#333"/>
  <text x="110" y="110" text-anchor="middle" font-family="monospace" font-size="11">{$label}</text>
  <foreignObject x="10" y="130" width="200" height="70">
    <div xmlns="http://www.w3.org/1999/xhtml" style="font-size:9px;word-break:break-all;text-align:center;padding:4px;">{$encoded}</div>
  </foreignObject>
</svg>
SVG;
    }
}