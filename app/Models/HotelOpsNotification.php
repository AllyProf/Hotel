<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelOpsNotification extends Model
{
    protected $fillable = [
        'hotel_id',
        'user_id',
        'audience',
        'type',
        'title',
        'body',
        'link_route',
        'link_params',
        'source_type',
        'source_id',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'link_params' => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }
}