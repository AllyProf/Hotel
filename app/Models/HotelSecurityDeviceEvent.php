<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelSecurityDeviceEvent extends HotelSecurityModel
{
    protected $fillable = [
        'hotel_id',
        'device_id',
        'external_event_id',
        'event_type',
        'message',
        'metadata',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(HotelSecurityDevice::class, 'device_id');
    }
}
