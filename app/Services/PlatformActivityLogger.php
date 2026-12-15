<?php

namespace App\Services;

use App\Auditing\PlatformAuditLogger;
use App\Auditing\Support\AuditContext;
use App\Models\Hotel;
use App\Models\PlatformActivityLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Compatibility facade for existing Admin controllers.
 * New code should prefer App\Auditing\PlatformAuditLogger.
 */
class PlatformActivityLogger
{
    public function __construct(private PlatformAuditLogger $audit) {}

    public function log(string $action, string $summary, ?Hotel $hotel = null, ?Model $subject = null, array $details = []): ?PlatformActivityLog
    {
        return $this->audit->log(
            action: $action,
            summary: $summary,
            hotel: $hotel,
            subject: $subject,
            details: $details,
            context: AuditContext::capture(hotelId: $hotel?->id),
        );
    }
}
