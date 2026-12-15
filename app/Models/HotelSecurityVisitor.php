<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HotelSecurityVisitor extends HotelSecurityModel
{
    public const STATUS_INSIDE = 'inside';

    public const STATUS_CHECKED_OUT = 'checked_out';

    public const STATUS_DENIED = 'denied';

    protected $fillable = [
        'hotel_id',
        'visitor_code',
        'first_name',
        'last_name',
        'phone',
        'email',
        'company',
        'host_name',
        'host_user_id',
        'purpose',
        'identity_type',
        'identity_reference',
        'badge_number',
        'status',
        'checked_in_at',
        'checked_out_at',
        'checked_in_by',
        'checked_out_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
        ];
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_user_id');
    }

    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function checkedOutBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_out_by');
    }

    public function accessCredentials(): HasMany
    {
        return $this->hasMany(HotelSecurityAccessCredential::class, 'visitor_id');
    }

    public function accessEvents(): HasMany
    {
        return $this->hasMany(HotelSecurityAccessEvent::class, 'visitor_id');
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.($this->last_name ?? ''));
    }
}
