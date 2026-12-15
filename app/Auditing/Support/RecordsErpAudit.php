<?php

namespace App\Auditing\Support;

use App\Auditing\HotelAuditLogger;
use App\Models\Hotel;
use App\Models\HotelAuditEvent;
use Illuminate\Database\Eloquent\Model;

trait RecordsErpAudit
{
    protected function auditErp(
        Hotel $hotel,
        string $event,
        string $summary,
        ?Model $subject = null,
        array $properties = [],
        ?string $subjectDisplay = null,
    ): void {
        try {
            app(HotelAuditLogger::class)->log(
                hotel: $hotel,
                event: $event,
                summary: $summary,
                subject: $subject,
                properties: $properties,
                category: HotelAuditEvent::CATEGORY_ERP,
                subjectDisplay: $subjectDisplay,
            );
        } catch (\Throwable) {
            // Never block operational flows on audit write failure.
        }
    }
}
