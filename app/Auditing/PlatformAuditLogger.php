<?php

namespace App\Auditing;

use App\Auditing\Support\AuditContext;
use App\Models\Hotel;
use App\Models\PlatformActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class PlatformAuditLogger
{
    public function log(
        string $action,
        string $summary,
        ?Hotel $hotel = null,
        ?Model $subject = null,
        array $details = [],
        ?AuditContext $context = null,
    ): ?PlatformActivityLog {
        if (! config('auditing.enabled', true)) {
            return null;
        }

        $context ??= AuditContext::capture(hotelId: $hotel?->id);

        $row = PlatformActivityLog::query()->create([
            'user_id' => $context->actorUserId,
            'impersonator_user_id' => $context->impersonatorUserId,
            'hotel_id' => $hotel?->id ?? $context->hotelId,
            'branch_id' => $context->branchId,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'summary' => mb_substr($summary, 0, 255),
            'details' => $details !== [] ? $details : null,
            'ip_address' => $context->ipAddress,
            'user_agent' => $context->userAgent,
            'request_id' => $context->requestId,
            'occurred_at' => now(),
        ]);

        $this->mirror($row->toArray());

        return $row;
    }

    /** @param  array<string, mixed>  $payload */
    private function mirror(array $payload): void
    {
        if (! config('auditing.mirror_to_file', true)) {
            return;
        }

        try {
            Log::channel((string) config('auditing.log_channel', 'audit'))->info('platform.audit', $payload);
        } catch (\Throwable) {
            //
        }
    }
}
