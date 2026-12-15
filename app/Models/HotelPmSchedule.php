<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelPmSchedule extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAUSED = 'paused';

    protected $fillable = [
        'hotel_id',
        'hotel_asset_id',
        'title',
        'category',
        'frequency',
        'interval_days',
        'next_due_on',
        'last_completed_on',
        'status',
        'assigned_to',
        'instructions',
    ];

    protected function casts(): array
    {
        return [
            'next_due_on' => 'date',
            'last_completed_on' => 'date',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(HotelAsset::class, 'hotel_asset_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}