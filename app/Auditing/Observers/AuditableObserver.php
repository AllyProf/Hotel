<?php

namespace App\Auditing\Observers;

use App\Auditing\HotelAuditLogger;
use App\Auditing\PlatformAuditLogger;
use App\Auditing\Support\AuditContext;
use App\Auditing\Support\AuditDiff;
use App\Models\Hotel;
use App\Models\HotelAuditEvent;
use Illuminate\Database\Eloquent\Model;

class AuditableObserver
{
    public function __construct(
        private PlatformAuditLogger $platform,
        private HotelAuditLogger $hotel,
    ) {}

    public function created(Model $model): void
    {
        $this->record($model, 'created');
    }

    public function updated(Model $model): void
    {
        $this->record($model, 'updated');
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'deleted');
    }

    private function record(Model $model, string $lifecycle): void
    {
        if (! config('auditing.enabled', true)) {
            return;
        }

        $config = config('auditing.models.'.$model::class);
        if (! is_array($config)) {
            return;
        }

        $events = $config['events'] ?? ['created', 'updated', 'deleted'];
        if (! in_array($lifecycle, $events, true)) {
            return;
        }

        $only = $config['attributes'] ?? null;
        $ignore = $config['ignore'] ?? [];
        $diff = AuditDiff::forModel($model, $lifecycle, $only, $ignore);

        if ($lifecycle === 'updated' && ($diff['old'] ?? []) === [] && ($diff['new'] ?? []) === []) {
            return;
        }

        $basename = class_basename($model);
        $event = strtolower($basename).'.'.$lifecycle;
        $summary = $basename.' '.$lifecycle.($model->getKey() ? ' #'.$model->getKey() : '');
        $scope = $config['scope'] ?? 'auto';
        $hotelId = $this->resolveHotelId($model, $scope);

        if ($scope === 'platform' || ($scope === 'auto' && ! $hotelId)) {
            $this->platform->log(
                action: $event,
                summary: $summary,
                hotel: $hotelId ? Hotel::query()->find($hotelId) : null,
                subject: $model,
                details: $diff,
            );

            return;
        }

        if (! $hotelId) {
            return;
        }

        $category = match (true) {
            str_contains($event, 'setting') => HotelAuditEvent::CATEGORY_SETTINGS,
            str_contains($event, 'user') || str_contains($event, 'role') => HotelAuditEvent::CATEGORY_STAFF,
            str_contains($event, 'pos') || str_contains($event, 'purchase') || str_contains($event, 'expense') || str_contains($event, 'indent') || str_contains($event, 'vendor') => HotelAuditEvent::CATEGORY_ERP,
            str_contains($event, 'reservation') || str_contains($event, 'paymentlink') || str_contains($event, 'guest') => HotelAuditEvent::CATEGORY_PMS,
            default => HotelAuditEvent::CATEGORY_SYSTEM,
        };

        $this->hotel->log(
            hotel: $hotelId,
            event: $event,
            summary: $summary,
            subject: $model,
            properties: $diff,
            category: $category,
            subjectDisplay: $this->display($model),
            context: AuditContext::capture(hotelId: $hotelId),
        );
    }

    private function resolveHotelId(Model $model, string $scope): ?int
    {
        if ($model instanceof Hotel) {
            return $model->id;
        }

        if (isset($model->hotel_id) && $model->hotel_id) {
            return (int) $model->hotel_id;
        }

        if ($scope === 'auto' && method_exists($model, 'hotel') && $model->relationLoaded('hotel') === false) {
            try {
                return $model->hotel?->id;
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    private function display(Model $model): ?string
    {
        foreach (['name', 'email', 'slug', 'display_name'] as $attr) {
            $value = $model->getAttribute($attr);
            if (is_string($value) && $value !== '') {
                return mb_substr($value, 0, 180);
            }
        }

        return $model->getKey() ? '#'.$model->getKey() : null;
    }
}
