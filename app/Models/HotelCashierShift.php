<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelCashierShift extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'hotel_id',
        'opened_by',
        'closed_by',
        'status',
        'outlet',
        'business_date',
        'opened_at',
        'closed_at',
        'opening_float',
        'closing_cash_counted',
        'expected_cash',
        'expected_card',
        'expected_transfer',
        'expected_other',
        'cash_variance',
        'payment_count',
        'opening_notes',
        'closing_notes',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'business_date' => 'date',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'opening_float' => 'decimal:2',
            'closing_cash_counted' => 'decimal:2',
            'expected_cash' => 'decimal:2',
            'expected_card' => 'decimal:2',
            'expected_transfer' => 'decimal:2',
            'expected_other' => 'decimal:2',
            'cash_variance' => 'decimal:2',
            'meta' => 'array',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }
}
