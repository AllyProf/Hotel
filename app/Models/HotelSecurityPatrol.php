<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HotelSecurityPatrol extends HotelSecurityModel
{
    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_MISSED = 'missed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'hotel_id',
        'reference_no',
        'name',
        'assigned_personnel_id',
        'starts_at',
        'ends_at',
        'started_at',
        'completed_at',
        'status',
        'notes',
        'scheduled_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function assignedPersonnel(): BelongsTo
    {
        return $this->belongsTo(HotelSecurityPersonnel::class, 'assigned_personnel_id');
    }

    public function scheduler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scheduled_by');
    }

    public function checkpoints(): BelongsToMany
    {
        return $this->belongsToMany(
            HotelSecurityCheckpoint::class,
            'hotel_security_patrol_checkpoints',
            'patrol_id',
            'checkpoint_id',
        )->withPivot(['id', 'hotel_id', 'sequence', 'offset_minutes', 'grace_minutes'])
            ->withTimestamps()
            ->orderByPivot('sequence');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(HotelSecurityCheckpointVisit::class, 'patrol_id');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(HotelSecurityAlert::class, 'patrol_id');
    }
}
