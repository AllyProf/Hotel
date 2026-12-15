<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelBusinessDay extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'hotel_id',
        'business_date',
        'status',
        'opened_at',
        'closed_at',
        'opened_by',
        'closed_by',
        'rooms_occupied',
        'arrivals',
        'departures',
        'room_revenue',
        'folio_charges',
        'payments_collected',
        'exceptions',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'business_date' => 'date',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'room_revenue' => 'decimal:2',
            'folio_charges' => 'decimal:2',
            'payments_collected' => 'decimal:2',
            'exceptions' => 'array',
            'meta' => 'array',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }
}
