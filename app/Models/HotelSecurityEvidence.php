<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelSecurityEvidence extends HotelSecurityModel
{
    protected $table = 'hotel_security_evidence';

    protected $fillable = [
        'hotel_id',
        'incident_id',
        'uploaded_by',
        'original_name',
        'storage_path',
        'mime_type',
        'size_bytes',
        'sha256',
    ];

    public function incident(): BelongsTo
    {
        return $this->belongsTo(HotelSecurityIncident::class, 'incident_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
