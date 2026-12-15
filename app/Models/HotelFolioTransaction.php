<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class HotelFolioTransaction extends Model
{
    public const TYPE_ROOM = 'room';

    public const TYPE_SERVICE = 'service';

    public const TYPE_PAYMENT = 'payment';

    public const TYPE_ADJUSTMENT = 'adjustment';

    public const TYPE_DEPOSIT = 'deposit';

    protected $fillable = [
        'hotel_id',
        'cm_reservation_id',
        'business_date',
        'type',
        'subtype',
        'description',
        'amount',
        'currency',
        'source_type',
        'source_id',
        'posted_by',
        'posted_at',
        'voided_at',
        'voided_by',
        'void_reason',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'business_date' => 'date',
            'amount' => 'decimal:2',
            'posted_at' => 'datetime',
            'voided_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(CmReservation::class, 'cm_reservation_id');
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    public function scopeActive($query)
    {
        return $query->whereNull('voided_at');
    }
}
