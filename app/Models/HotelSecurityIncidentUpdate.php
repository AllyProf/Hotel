<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelSecurityIncidentUpdate extends HotelSecurityModel
{
    protected $fillable = [
        'hotel_id',
        'incident_id',
        'user_id',
        'event_type',
        'from_status',
        'to_status',
        'body',
    ];

    public function incident(): BelongsTo
    {
        return $this->belongsTo(HotelSecurityIncident::class, 'incident_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
