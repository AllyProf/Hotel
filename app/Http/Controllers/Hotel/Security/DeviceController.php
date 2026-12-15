<?php

namespace App\Http\Controllers\Hotel\Security;

use App\Http\Requests\Hotel\Security\SimulateDeviceEventRequest;
use App\Http\Requests\Hotel\Security\StoreDeviceRequest;
use App\Models\HotelSecurityDevice;
use App\Models\HotelSecurityDeviceEvent;
use App\Services\HotelSecurityDeviceIntegrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DeviceController extends SecurityController
{
    public function __construct(private HotelSecurityDeviceIntegrationService $integration) {}

    public function index(): View
    {
        $hotel = $this->hotel();
        $this->authorize('viewDevices', $hotel);

        $devices = HotelSecurityDevice::query()
            ->where('hotel_id', $hotel->id)
            ->orderByDesc('id')
            ->get();

        return view('hotel.security.devices.index', [
            'hotel' => $hotel,
            'devices' => $devices,
            'deviceTypes' => [
                'camera' => __('CCTV Camera'),
                'nvr_vms' => __('NVR / VMS'),
                'access_control' => __('Access control'),
                'rfid_reader' => __('RFID reader'),
                'alarm' => __('Alarm panel'),
                'iot_sensor' => __('IoT sensor'),
            ],
            'modes' => [
                HotelSecurityDevice::MODE_SIMULATED => __('Simulated (manual / demo events)'),
                HotelSecurityDevice::MODE_WEBHOOK => __('Webhook integration'),
            ],
        ]);
    }

    public function store(StoreDeviceRequest $request): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('manageDevices', $hotel);

        $data = $request->validated();
        $device = HotelSecurityDevice::query()->create([
            'hotel_id' => $hotel->id,
            'name' => $data['name'],
            'device_type' => $data['device_type'],
            'provider' => $data['provider'] ?? 'generic',
            'integration_mode' => $data['integration_mode'],
            'location' => $data['location'] ?? null,
            'serial_number' => $data['serial_number'] ?? null,
            'connection_status' => HotelSecurityDevice::STATUS_UNKNOWN,
            'is_active' => true,
            'created_by' => auth()->id(),
        ]);

        if ($device->integration_mode === HotelSecurityDevice::MODE_WEBHOOK) {
            $token = $this->integration->issueWebhookToken($device);

            return redirect()
                ->route('hotel.security.devices.show', $device)
                ->with('success', __('Device registered. Copy the webhook token now — it will not be shown again.'))
                ->with('webhook_token', $token);
        }

        return redirect()
            ->route('hotel.security.devices.show', $device)
            ->with('success', __('Simulated device registered.'));
    }

    public function show(HotelSecurityDevice $securityDevice): View
    {
        $hotel = $this->hotel();
        $this->authorize('viewDevices', $hotel);

        $events = HotelSecurityDeviceEvent::query()
            ->where('hotel_id', $hotel->id)
            ->where('device_id', $securityDevice->id)
            ->latest('occurred_at')
            ->limit(40)
            ->get();

        return view('hotel.security.devices.show', [
            'hotel' => $hotel,
            'device' => $securityDevice,
            'events' => $events,
            'webhookUrl' => url('/webhooks/security/devices/'.$securityDevice->public_id),
        ]);
    }

    public function simulate(
        SimulateDeviceEventRequest $request,
        HotelSecurityDevice $securityDevice,
    ): RedirectResponse {
        $hotel = $this->hotel();
        $this->authorize('manageDevices', $hotel);

        $this->integration->simulate($hotel, $securityDevice, $request->validated());

        return back()->with('success', __('Device event simulated.'));
    }

    public function rotateWebhookToken(HotelSecurityDevice $securityDevice): RedirectResponse
    {
        $hotel = $this->hotel();
        $this->authorize('manageDevices', $hotel);

        abort_unless($securityDevice->integration_mode === HotelSecurityDevice::MODE_WEBHOOK, 422);

        $token = $this->integration->issueWebhookToken($securityDevice);

        return back()
            ->with('success', __('Webhook token re-issued. Copy it now.'))
            ->with('webhook_token', $token);
    }
}