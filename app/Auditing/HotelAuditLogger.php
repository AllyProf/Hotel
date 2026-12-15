<?php

namespace App\Auditing;

use App\Auditing\Support\AuditContext;
use App\Models\Hotel;
use App\Models\HotelAuditEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class HotelAuditLogger
{
    public function log(
        Hotel|int $hotel,
        string $event,
        string $summary,
        ?Model $subject = null,
        array $properties = [],
        string $category = HotelAuditEvent::CATEGORY_SYSTEM,
        ?string $subjectDisplay = null,
        ?AuditContext $context = null,
    ): ?HotelAuditEvent {
        if (! config('auditing.enabled', true)) {
            return null;
        }

        $hotelId = $hotel instanceof Hotel ? $hotel->id : (int) $hotel;
        $context ??= AuditContext::capture(hotelId: $hotelId);

        $row = HotelAuditEvent::query()->create([
            'hotel_id' => $hotelId,
            'branch_id' => $context->branchId,
            'actor_user_id' => $context->actorUserId,
            'impersonator_user_id' => $context->impersonatorUserId,
            'event' => $event,
            'category' => $category,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'subject_display' => $subjectDisplay,
            'summary' => mb_substr($summary, 0, 255),
            'properties' => $properties !== [] ? $properties : null,
            'ip_address' => $context->ipAddress,
            'user_agent' => $context->userAgent,
            'request_id' => $context->requestId,
            'occurred_at' => now(),
        ]);

        $this->mirror('hotel', $row->toArray());

        return $row;
    }

    /** @param  array<string, mixed>  $payload */
    private function mirror(string $scope, array $payload): void
    {
        if (! config('auditing.mirror_to_file', true)) {
            return;
        }

        try {
            Log::channel((string) config('auditing.log_channel', 'audit'))->info($scope.'.audit', $payload);
        } catch (\Throwable) {
            //
        }
    }
}
