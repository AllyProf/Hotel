<?php

namespace App\Services;

use App\Auditing\HotelAuditLogger;
use App\Models\Hotel;
use App\Models\HotelAuditEvent;
use App\Models\HotelSecurityAccessCredential;
use App\Models\HotelSecurityAccessEvent;
use App\Models\HotelSecurityAlert;
use App\Models\HotelSecurityDevice;
use App\Models\HotelSecurityDeviceEvent;
use App\Models\HotelSecurityVisitor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HotelSecurityDeviceIntegrationService
{
    private const EVENTS_BY_DEVICE_TYPE = [
        'camera' => ['device.heartbeat', 'camera.online', 'camera.offline', 'camera.motion'],
        'nvr_vms' => ['device.heartbeat', 'camera.online', 'camera.offline', 'camera.motion'],
        'access_control' => ['device.heartbeat', 'access.granted', 'access.denied'],
        'rfid_reader' => ['device.heartbeat', 'access.granted', 'access.denied'],
        'alarm' => ['device.heartbeat', 'alarm.triggered', 'alarm.cleared'],
        'iot_sensor' => ['device.heartbeat', 'sensor.value', 'alarm.triggered', 'alarm.cleared'],
    ];

    public function __construct(
        private HotelSecurityAlertService $alerts,
        private HotelAuditLogger $audit,
    ) {}

    public function issueWebhookToken(HotelSecurityDevice $device): string
    {
        $token = Str::random(64);
        $device->forceFill(['webhook_token_hash' => hash('sha256', $token)])->save();

        return $token;
    }

    /**
     * Authenticate a device and persist a normalized event. The raw credential code is never stored.
     *
     * @param  array<string, mixed>  $payload
     */
    public function ingest(string $publicId, string $token, array $payload): HotelSecurityDeviceEvent
    {
        $device = HotelSecurityDevice::query()
            ->where('public_id', $publicId)
            ->where('is_active', true)
            ->first();

        abort_unless(
            $device && $device->integration_mode === HotelSecurityDevice::MODE_WEBHOOK
            && is_string($device->webhook_token_hash)
            && hash_equals($device->webhook_token_hash, hash('sha256', $token)),
            401,
        );

        return $this->recordEvent($device, $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function simulate(Hotel $hotel, HotelSecurityDevice $device, array $payload): HotelSecurityDeviceEvent
    {
        abort_unless((int) $device->hotel_id === (int) $hotel->id, 404);
        abort_unless($device->is_active && $device->integration_mode === HotelSecurityDevice::MODE_SIMULATED, 422);

        return $this->recordEvent($device, $payload);
    }

    public function monitor(Hotel $hotel): int
    {
        $created = 0;
        $devices = HotelSecurityDevice::query()
            ->where('hotel_id', $hotel->id)
            ->where('is_active', true)
            ->where('integration_mode', HotelSecurityDevice::MODE_WEBHOOK)
            ->get();

        foreach ($devices as $device) {
            $lastSeen = $device->last_seen_at ?? $device->created_at;
            if ($lastSeen && $lastSeen->greaterThan(now()->subMinutes(5))) {
                continue;
            }

            if ($device->connection_status !== HotelSecurityDevice::STATUS_OFFLINE) {
                $device->update(['connection_status' => HotelSecurityDevice::STATUS_OFFLINE]);
                $alert = $this->alerts->create($hotel, [
                    'alert_key' => 'device-offline:'.$device->id,
                    'alert_type' => 'device_offline',
                    'severity' => 'high',
                    'title' => __('Security device offline'),
                    'message' => __(':device has not checked in for more than five minutes.', ['device' => $device->name]),
                    'device_id' => $device->id,
                    'occurred_at' => $lastSeen,
                ]);
                $created += (int) $alert->wasRecentlyCreated;
            }
        }

        return $created;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function recordEvent(HotelSecurityDevice $device, array $payload): HotelSecurityDeviceEvent
    {
        $eventType = (string) $payload['event_type'];
        abort_unless(in_array($eventType, self::EVENTS_BY_DEVICE_TYPE[$device->device_type] ?? [], true), 422);

        return DB::transaction(function () use ($device, $payload, $eventType) {
            $externalId = $payload['external_event_id'] ?? null;
            if (is_string($externalId) && $externalId !== '') {
                $existing = HotelSecurityDeviceEvent::query()
                    ->where('hotel_id', $device->hotel_id)
                    ->where('device_id', $device->id)
                    ->where('external_event_id', $externalId)
                    ->first();
                if ($existing) {
                    return $existing;
                }
            }

            $occurredAt = $payload['occurred_at'] ?? now();
            $metadata = is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [];
            $event = HotelSecurityDeviceEvent::query()->create([
                'hotel_id' => $device->hotel_id,
                'device_id' => $device->id,
                'external_event_id' => $externalId,
                'event_type' => $eventType,
                'message' => $payload['message'] ?? null,
                'metadata' => $metadata,
                'occurred_at' => $occurredAt,
            ]);

            $status = match ($eventType) {
                'camera.offline' => HotelSecurityDevice::STATUS_OFFLINE,
                'alarm.triggered' => HotelSecurityDevice::STATUS_ALARM,
                default => HotelSecurityDevice::STATUS_ONLINE,
            };
            $device->update([
                'connection_status' => $status,
                'last_seen_at' => now(),
            ]);

            if (in_array($eventType, ['access.granted', 'access.denied'], true)) {
                $this->recordAccessEvent($device, $event, $payload, $eventType);
            }

            if ($eventType === 'alarm.triggered') {
                $this->alerts->create($device->hotel, [
                    'alert_key' => 'alarm-active:'.$device->id,
                    'alert_type' => 'alarm',
                    'severity' => 'critical',
                    'title' => __('Security alarm triggered'),
                    'message' => $payload['message'] ?? __('An alarm was triggered by :device.', ['device' => $device->name]),
                    'device_id' => $device->id,
                    'occurred_at' => $occurredAt,
                    'details' => $metadata,
                ]);
            } elseif ($eventType === 'alarm.cleared') {
                $alert = HotelSecurityAlert::query()
                    ->where('hotel_id', $device->hotel_id)
                    ->where('device_id', $device->id)
                    ->where('alert_key', 'alarm-active:'.$device->id)
                    ->whereIn('status', [HotelSecurityAlert::STATUS_OPEN, HotelSecurityAlert::STATUS_ACKNOWLEDGED])
                    ->first();
                if ($alert) {
                    $alert->update([
                        'status' => HotelSecurityAlert::STATUS_RESOLVED,
                        'resolved_at' => now(),
                    ]);
                    $this->audit->log(
                        $device->hotel,
                        'security.alert.auto_resolved',
                        'Security alarm cleared: '.$device->name,
                        $alert,
                        ['device_event_id' => $event->id],
                        HotelAuditEvent::CATEGORY_SECURITY,
                        $device->name,
                    );
                }
            }

            $this->audit->log(
                $device->hotel,
                'security.device.event',
                'Security device event received: '.$eventType,
                $event,
                [
                    'device_id' => $device->id,
                    'event_type' => $eventType,
                ],
                HotelAuditEvent::CATEGORY_SECURITY,
                $device->name,
            );

            return $event;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function recordAccessEvent(
        HotelSecurityDevice $device,
        HotelSecurityDeviceEvent $event,
        array $payload,
        string $eventType,
    ): void {
        $code = $payload['credential_code'] ?? null;
        $credential = is_string($code) && $code !== ''
            ? HotelSecurityAccessCredential::query()
                ->where('hotel_id', $device->hotel_id)
                ->where('credential_hash', hash('sha256', $code))
                ->where('status', 'active')
                ->where(fn ($query) => $query->whereNull('valid_from')->orWhere('valid_from', '<=', now()))
                ->where(fn ($query) => $query->whereNull('valid_until')->orWhere('valid_until', '>=', now()))
                ->with(['visitor', 'personnel'])
                ->first()
            : null;
        $decision = $eventType === 'access.granted' ? 'granted' : 'denied';
        $direction = in_array($payload['direction'] ?? null, ['entry', 'exit'], true)
            ? $payload['direction']
            : null;
        $visitor = $credential?->visitor;
        if ($visitor && (int) $visitor->hotel_id !== (int) $device->hotel_id) {
            $visitor = null;
        }
        $personnel = $credential?->personnel;
        if ($personnel && (int) $personnel->hotel_id !== (int) $device->hotel_id) {
            $personnel = null;
        }

        HotelSecurityAccessEvent::query()->create([
            'hotel_id' => $device->hotel_id,
            'device_id' => $device->id,
            'personnel_id' => $personnel?->id,
            'visitor_id' => $visitor?->id,
            'credential_last4' => $credential?->credential_last4,
            'access_point' => $payload['access_point'] ?? $device->location ?? $device->name,
            'event_type' => $direction ?? 'unknown',
            'decision' => $decision,
            'detail' => $payload['detail'] ?? $payload['message'] ?? null,
            'occurred_at' => $payload['occurred_at'] ?? now(),
            'recorded_by' => null,
        ]);

        if ($decision === 'granted' && $visitor && $direction === 'entry') {
            $visitor->update([
                'status' => HotelSecurityVisitor::STATUS_INSIDE,
                'checked_in_at' => $visitor->checked_in_at ?? $event->occurred_at,
                'checked_out_at' => null,
            ]);
        } elseif ($decision === 'granted' && $visitor && $direction === 'exit'
            && $visitor->status === HotelSecurityVisitor::STATUS_INSIDE) {
            $visitor->update([
                'status' => HotelSecurityVisitor::STATUS_CHECKED_OUT,
                'checked_out_at' => $event->occurred_at,
            ]);
        }

        if ($decision === 'denied') {
            $this->alerts->create($device->hotel, [
                'alert_key' => 'access-denied:'.$device->id.':'.$event->id,
                'alert_type' => 'access_denied',
                'severity' => 'medium',
                'title' => __('Access denied'),
                'message' => $payload['detail'] ?? __('Access was denied at :location.', [
                    'location' => $payload['access_point'] ?? $device->location ?? $device->name,
                ]),
                'device_id' => $device->id,
                'occurred_at' => $payload['occurred_at'] ?? now(),
                'details' => ['access_event_id' => $event->id],
            ]);
        }
    }
}
