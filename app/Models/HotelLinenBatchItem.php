<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelLinenBatchItem extends Model
{
    protected $fillable = [
        'hotel_linen_batch_id',
        'item_type',
        'quantity',
        'condition',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(HotelLinenBatch::class, 'hotel_linen_batch_id');
    }
}