<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelCityLedgerEntry extends Model
{
    public const TYPE_CHARGE = 'charge';

    public const TYPE_PAYMENT = 'payment';

    public const TYPE_ADJUSTMENT = 'adjustment';

    protected $fillable = [
        'hotel_id',
        'hotel_company_id',
        'cm_reservation_id',
        'business_date',
        'type',
        'reference',
        'description',
        'amount',
        'currency',
        'posted_by',
        'posted_at',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'business_date' => 'date',
            'amount' => 'decimal:2',
            'posted_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(HotelCompany::class, 'hotel_company_id');
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(CmReservation::class, 'cm_reservation_id');
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }
}
