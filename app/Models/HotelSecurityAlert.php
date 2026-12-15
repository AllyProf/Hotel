<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelSecurityAlert extends HotelSecurityModel
{
    public const STATUS_OPEN = 'open';

    public const STATUS_ACKNOWLEDGED = 'acknowledged';

    public const STATUS_RESOLVED = 'resolved';

    protected $fillable = [
        'hotel_id',
        'alert_key',
        'alert_type',
        'severity',
        'status',
        'title',
        'message',
        'device_id',
        'incident_id',
        'patrol_id',
        'occurred_at',
        'acknowledged_by',
        'acknowledged_at',
        'resolved_by',
        'resolved_at',
        'details',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'resolved_at' => 'datetime',
            'details' => 'array',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(HotelSecurityDevice::class, 'device_id');
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(HotelSecurityIncident::class, 'incident_id');
    }

    public function patrol(): BelongsTo
    {
        return $this->belongsTo(HotelSecurityPatrol::class, 'patrol_id');
    }

    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
