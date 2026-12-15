<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    protected $fillable = [
        'integrations',
        'general',
        'branding',
        'security',
        'communications',
        'hotel_defaults',
        'backup',
        'billing',
    ];

    protected function casts(): array
    {
        return [
            'integrations' => 'array',
            'general' => 'array',
            'branding' => 'array',
            'security' => 'array',
            'communications' => 'array',
            'hotel_defaults' => 'array',
            'backup' => 'array',
            'billing' => 'array',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate([]);
    }
}
