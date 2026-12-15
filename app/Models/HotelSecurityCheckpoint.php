<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class HotelSecurityCheckpoint extends HotelSecurityModel
{
    protected $fillable = [
        'hotel_id',
        'public_id',
        'name',
        'location',
        'instructions',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $checkpoint) {
            $checkpoint->public_id ??= (string) Str::uuid();
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function patrols(): BelongsToMany
    {
        return $this->belongsToMany(
            HotelSecurityPatrol::class,
            'hotel_security_patrol_checkpoints',
            'checkpoint_id',
            'patrol_id',
        )->withPivot(['id', 'hotel_id', 'sequence', 'offset_minutes', 'grace_minutes'])
            ->withTimestamps();
    }

    public function visits(): HasMany
    {
        return $this->hasMany(HotelSecurityCheckpointVisit::class, 'checkpoint_id');
    }
}
