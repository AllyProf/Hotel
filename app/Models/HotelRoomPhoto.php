<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class HotelRoomPhoto extends Model
{
    protected $fillable = [
        'hotel_id',
        'hotel_room_id',
        'path',
        'width',
        'height',
        'bytes',
        'caption',
        'sort_order',
        'is_primary',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'width' => 'integer',
            'height' => 'integer',
            'bytes' => 'integer',
        ];
    }

    public function pixelCount(): int
    {
        return max(0, (int) $this->width) * max(0, (int) $this->height);
    }

    protected static function booted(): void
    {
        static::deleting(function (HotelRoomPhoto $photo) {
            if ($photo->path && Storage::disk('public')->exists($photo->path)) {
                Storage::disk('public')->delete($photo->path);
            }
        });
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(HotelRoom::class, 'hotel_room_id');
    }

    public function url(): string
    {
        $path = ltrim(str_replace('\\', '/', (string) $this->path), '/');
        $base = rtrim(request()->getBasePath(), '/');

        // Prefer the public/storage symlink (static file, no session cookies).
        // Fall back to MediaController when the symlink file is missing.
        if ($path !== '' && Storage::disk('public')->exists($path)) {
            return $base.'/storage/'.$path;
        }

        return $base.'/media/'.$path;
    }
}
