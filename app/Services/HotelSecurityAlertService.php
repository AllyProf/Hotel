<?php

namespace App\Services;

use App\Auditing\HotelAuditLogger;
use App\Models\Hotel;
use App\Models\HotelAuditEvent;
use App\Models\HotelSecurityAlert;

class HotelSecurityAlertService
{
    public function __construct(private HotelAuditLogger $audit) {}

    /** @param  array<string, mixed>  $data */
    public function create(Hotel $hotel, array $data): HotelSecurityAlert
    {
        $attributes = array_merge([
            'hotel_id' => $hotel->id,
            'status' => HotelSecurityAlert::STATUS_OPEN,
            'occurred_at' => now(),
        ], $data);
        $key = $attributes['alert_key'] ?? null;

        if (is_string($key) && $key !== '') {
            $alert = HotelSecurityAlert::query()->firstOrCreate([
                'hotel_id' => $hotel->id,
                'alert_key' => $key,
            ], $attributes);
        } else {
            $alert = HotelSecurityAlert::query()->create($attributes);
        }

        if ($alert->wasRecentlyCreated) {
            $this->audit->log(
                $hotel,
                'security.alert.created',
                'Security alert created: '.$alert->title,
                $alert,
                [
                    'alert_type' => $alert->alert_type,
                    'severity' => $alert->severity,
                ],
                HotelAuditEvent::CATEGORY_SECURITY,
                $alert->title,
            );
        }

        return $alert;
    }

    public function acknowledge(Hotel $hotel, HotelSecurityAlert $alert, int $userId): void
    {
        $this->assertOwns($hotel, $alert);
        if (! in_array($alert->status, [HotelSecurityAlert::STATUS_OPEN, HotelSecurityAlert::STATUS_ACKNOWLEDGED], true)) {
            throw new \InvalidArgumentException('Only open alerts can be acknowledged.');
        }

        $alert->update([
            'status' => HotelSecurityAlert::STATUS_ACKNOWLEDGED,
            'acknowledged_by' => $userId,
            'acknowledged_at' => $alert->acknowledged_at ?? now(),
        ]);
        $this->audit->log(
            $hotel,
            'security.alert.acknowledged',
            'Security alert acknowledged: '.$alert->title,
            $alert,
            [],
            HotelAuditEvent::CATEGORY_SECURITY,
            $alert->title,
        );
    }

    public function resolve(Hotel $hotel, HotelSecurityAlert $alert, int $userId): void
    {
        $this->assertOwns($hotel, $alert);
        if ($alert->status === HotelSecurityAlert::STATUS_RESOLVED) {
            throw new \InvalidArgumentException('This alert has already been resolved.');
        }

        $alert->update([
            'status' => HotelSecurityAlert::STATUS_RESOLVED,
            'resolved_by' => $userId,
            'resolved_at' => now(),
        ]);
        $this->audit->log(
            $hotel,
            'security.alert.resolved',
            'Security alert resolved: '.$alert->title,
            $alert,
            [],
            HotelAuditEvent::CATEGORY_SECURITY,
            $alert->title,
        );
    }

    private function assertOwns(Hotel $hotel, HotelSecurityAlert $alert): void
    {
        abort_unless((int) $hotel->id === (int) $alert->hotel_id, 404);
    }
}
