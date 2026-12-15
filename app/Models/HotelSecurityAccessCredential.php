<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelSecurityAccessCredential extends HotelSecurityModel
{
    protected $fillable = [
        'hotel_id',
        'personnel_id',
        'visitor_id',
        'credential_hash',
        'credential_last4',
        'valid_from',
        'valid_until',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'valid_from' => 'datetime',
            'valid_until' => 'datetime',
        ];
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
