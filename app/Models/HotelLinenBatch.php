<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HotelLinenBatch extends Model
{
    public const STATUS_COLLECTED = 'collected';

    public const STATUS_WASHING = 'washing';

    public const STATUS_INSPECTION = 'inspection';

    public const STATUS_READY = 'ready';

    public const STATUS_DISTRIBUTED = 'distributed';

    protected $fillable = [
        'hotel_id',
        'reference',
        'batch_type',
        'status',
        'source_location',
        'hotel_room_unit_id',
        'cm_reservation_id',
        'item_count',
        'damaged_count',
        'missing_count',
        'handled_by',
        'notes',
        'collected_at',
        'washed_at',
        'ready_at',
        'distributed_at',
    ];

    protected function casts(): array
    {
        return [
            'collected_at' => 'datetime',
            'washed_at' => 'datetime',
            'ready_at' => 'datetime',
            'distributed_at' => 'datetime',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(HotelLinenBatchItem::class, 'hotel_linen_batch_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}