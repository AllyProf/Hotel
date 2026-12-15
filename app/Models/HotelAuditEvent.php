<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelAuditEvent extends Model
{
    public const CATEGORY_SYSTEM = 'system';

    public const CATEGORY_AUTH = 'auth';

    public const CATEGORY_PMS = 'pms';

    public const CATEGORY_SETTINGS = 'settings';

    public const CATEGORY_STAFF = 'staff';

    public const CATEGORY_BILLING = 'billing';

    public const CATEGORY_ERP = 'erp';

    public const CATEGORY_SECURITY = 'security';

    protected $fillable = [
        'hotel_id',
        'branch_id',
        'actor_user_id',
        'impersonator_user_id',
        'event',
        'category',
        'subject_type',
        'subject_id',
        'subject_display',
        'summary',
        'properties',
        'ip_address',
        'user_agent',
        'request_id',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function impersonator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'impersonator_user_id');
    }
}
