<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HotelAsset extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_RETIRED = 'retired';

    protected $fillable = [
        'hotel_id',
        'asset_number',
        'name',
        'category',
        'location',
        'hotel_room_unit_id',
        'purchase_date',
        'purchase_cost',
        'warranty_until',
        'supplier',
        'condition',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'purchase_cost' => 'decimal:2',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function roomUnit(): BelongsTo
    {
        return $this->belongsTo(HotelRoomUnit::class, 'hotel_room_unit_id');
    }

    public function pmSchedules(): HasMany
    {
        return $this->hasMany(HotelPmSchedule::class, 'hotel_asset_id');
    }
}