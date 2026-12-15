<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelOpsApproval extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const TYPE_EXPENSE = 'expense';

    public const TYPE_DISCOUNT = 'discount';

    public const TYPE_REFUND = 'refund';

    public const TYPE_LEAVE = 'leave';

    public const TYPE_STOCK_ADJUSTMENT = 'stock_adjustment';

    public const TYPE_PURCHASE = 'purchase';

    protected $fillable = [
        'hotel_id',
        'reference',
        'approval_type',
        'status',
        'title',
        'details',
        'amount',
        'currency',
        'subject_type',
        'subject_id',
        'payload',
        'requested_by',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payload' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}