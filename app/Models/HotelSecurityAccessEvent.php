<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelSecurityAccessEvent extends HotelSecurityModel
{
    protected $fillable = [
        'hotel_id',
        'device_id',
        'personnel_id',
        'visitor_id',
        'credential_last4',
        'access_point',
        'event_type',
        'decision',
        'detail',
        'occurred_at',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(HotelSecurityDevice::class, 'device_id');
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(HotelSecurityPersonnel::class, 'personnel_id');
    }

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(HotelSecurityVisitor::class, 'visitor_id');
    }
}
