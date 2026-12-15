<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class HotelSecurityDevice extends HotelSecurityModel
{
    public const MODE_SIMULATED = 'simulated';

    public const MODE_WEBHOOK = 'webhook';

    public const STATUS_UNKNOWN = 'unknown';

    public const STATUS_ONLINE = 'online';

    public const STATUS_OFFLINE = 'offline';

    public const STATUS_ALARM = 'alarm';

    protected $fillable = [
        'hotel_id',
        'public_id',
        'name',
        'device_type',
        'provider',
        'integration_mode',
        'location',
        'serial_number',
        'connection_status',
        'last_seen_at',
        'configuration',
        'webhook_token_hash',
        'is_active',
        'created_by',
    ];

    protected $hidden = [
        'webhook_token_hash',
    ];

    protected function casts(): array
    {
        return [
            'configuration' => 'array',
            'last_seen_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $device) {
            $device->public_id ??= (string) Str::uuid();
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(HotelSecurityDeviceEvent::class, 'device_id');
    }

    public function accessEvents(): HasMany
    {
        return $this->hasMany(HotelSecurityAccessEvent::class, 'device_id');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(HotelSecurityAlert::class, 'device_id');
    }
}
