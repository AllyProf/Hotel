<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelGuestServiceRequest extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_ASSIGNED = 'assigned';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const TYPE_INQUIRY = 'inquiry';

    public const TYPE_COMPLAINT = 'complaint';

    public const TYPE_WAKE_UP = 'wake_up';

    public const TYPE_TRANSPORT = 'transport';

    public const TYPE_EXTRA_BED = 'extra_bed';

    public const TYPE_ROOM_CHANGE = 'room_change';

    public const TYPE_ROOM_SERVICE = 'room_service';

    public const TYPE_AMENITY = 'amenity';

    public const TYPE_FEEDBACK = 'feedback';

    public const TYPE_OTHER = 'other';

    protected $fillable = [
        'hotel_id',
        'reference',
        'request_type',
        'priority',
        'status',
        'title',
        'description',
        'cm_reservation_id',
        'hotel_guest_id',
        'hotel_room_unit_id',
        'room_no',
        'department',
        'assigned_to',
        'created_by',
        'due_at',
        'completed_at',
        'completion_notes',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function roomUnit(): BelongsTo
    {
        return $this->belongsTo(HotelRoomUnit::class, 'hotel_room_unit_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(CmReservation::class, 'cm_reservation_id');
    }

    public function typeLabel(): string
    {
        return config('hotel_guest_services.request_types.'.$this->request_type, ucfirst(str_replace('_', ' ', (string) $this->request_type)));
    }

    public function statusLabel(): string
    {
        return config('hotel_guest_services.statuses.'.$this->status, ucfirst(str_replace('_', ' ', (string) $this->status)));
    }

    public function priorityLabel(): string
    {
        return config('hotel_guest_services.priorities.'.$this->priority, ucfirst((string) $this->priority));
    }

    public function isOpen(): bool
    {
        return ! in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED], true);
    }
}