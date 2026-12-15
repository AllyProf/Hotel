<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformDemoLead extends Model
{
    public const STATUS_NEW = 'new';

    public const STATUS_CONTACTED = 'contacted';

    public const STATUS_DEMO_DONE = 'demo_done';

    public const STATUS_CONVERTED = 'converted';

    public const STATUS_LOST = 'lost';

    protected $fillable = [
        'name', 'email', 'phone', 'hotel_name', 'city', 'country', 'source',
        'status', 'notes', 'next_follow_up_at', 'converted_hotel_id', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'next_follow_up_at' => 'date',
        ];
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_NEW => 'New',
            self::STATUS_CONTACTED => 'Contacted',
            self::STATUS_DEMO_DONE => 'Demo done',
            self::STATUS_CONVERTED => 'Converted',
            self::STATUS_LOST => 'Lost',
        ];
    }

    public function convertedHotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class, 'converted_hotel_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_CONVERTED => 'badge-success',
            self::STATUS_LOST => 'badge-secondary',
            self::STATUS_DEMO_DONE => 'badge-info',
            self::STATUS_CONTACTED => 'badge-primary',
            default => 'badge-warning',
        };
    }
}
