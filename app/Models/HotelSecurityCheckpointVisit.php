<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelSecurityCheckpointVisit extends HotelSecurityModel
{
    protected $fillable = [
        'hotel_id',
        'patrol_id',
        'checkpoint_id',
        'personnel_id',
        'scanned_by',
        'verification_method',
        'scanned_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'scanned_at' => 'datetime',
        ];
    }

    public function patrol(): BelongsTo
    {
        return $this->belongsTo(HotelSecurityPatrol::class, 'patrol_id');
    }

    public function checkpoint(): BelongsTo
    {
        return $this->belongsTo(HotelSecurityCheckpoint::class, 'checkpoint_id');
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(HotelSecurityPersonnel::class, 'personnel_id');
    }

    public function scanner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanned_by');
    }
}
