<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HotelSecurityIncident extends HotelSecurityModel
{
    public const STATUS_OPEN = 'open';

    public const STATUS_INVESTIGATING = 'investigating';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'hotel_id',
        'incident_no',
        'incident_type',
        'severity',
        'status',
        'title',
        'description',
        'location',
        'occurred_at',
        'reported_at',
        'reported_by',
        'assigned_personnel_id',
        'source_device_id',
        'resolved_at',
        'resolution_notes',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'reported_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function assignedPersonnel(): BelongsTo
    {
        return $this->belongsTo(HotelSecurityPersonnel::class, 'assigned_personnel_id');
    }

    public function sourceDevice(): BelongsTo
    {
        return $this->belongsTo(HotelSecurityDevice::class, 'source_device_id');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(HotelSecurityIncidentUpdate::class, 'incident_id')->latest();
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(HotelSecurityEvidence::class, 'incident_id')->latest();
    }
}
