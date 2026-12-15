<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HotelSecurityPersonnel extends HotelSecurityModel
{
    protected $table = 'hotel_security_personnel';

    public const ROLE_GUARD = 'guard';

    public const ROLE_SUPERVISOR = 'supervisor';

    public const ROLE_INVESTIGATOR = 'investigator';

    public const ROLE_ACCESS_OPERATOR = 'access_operator';

    public const ROLE_MANAGER = 'security_manager';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'hotel_id',
        'user_id',
        'security_role',
        'status',
        'notes',
        'assigned_by',
    ];

    public static function roles(): array
    {
        return [
            self::ROLE_GUARD => __('Security guard'),
            self::ROLE_SUPERVISOR => __('Security supervisor'),
            self::ROLE_INVESTIGATOR => __('Incident investigator'),
            self::ROLE_ACCESS_OPERATOR => __('Access operator'),
            self::ROLE_MANAGER => __('Security manager'),
        ];
    }

    /** @return list<string> */
    public function permissionKeys(): array
    {
        return match ($this->security_role) {
            self::ROLE_GUARD => [
                'security.view',
                'security.shifts.view',
                'security.patrol',
                'security.incidents.report',
                'security.visitors.view',
                'security.visitors.manage',
                'security.access.view',
            ],
            self::ROLE_SUPERVISOR => [
                'security.view',
                'security.personnel.manage',
                'security.devices.view',
                'security.shifts.manage',
                'security.patrol',
                'security.patrols.manage',
                'security.incidents.view',
                'security.incidents.report',
                'security.incidents.manage',
                'security.visitors.view',
                'security.visitors.manage',
                'security.access.view',
                'security.access.manage',
                'security.alerts.view',
                'security.alerts.manage',
                'security.reports.view',
                'security.lost_found.manage',
            ],
            self::ROLE_INVESTIGATOR => [
                'security.view',
                'security.incidents.view',
                'security.incidents.report',
                'security.incidents.manage',
                'security.alerts.view',
                'security.reports.view',
            ],
            self::ROLE_ACCESS_OPERATOR => [
                'security.view',
                'security.devices.view',
                'security.visitors.view',
                'security.visitors.manage',
                'security.access.view',
                'security.access.manage',
                'security.alerts.view',
                'security.incidents.report',
            ],
            self::ROLE_MANAGER => [
                'security.view',
                'security.personnel.manage',
                'security.devices.view',
                'security.devices.manage',
                'security.shifts.view',
                'security.shifts.manage',
                'security.patrol',
                'security.patrols.manage',
                'security.incidents.view',
                'security.incidents.report',
                'security.incidents.manage',
                'security.visitors.view',
                'security.visitors.manage',
                'security.access.view',
                'security.access.manage',
                'security.alerts.view',
                'security.alerts.manage',
                'security.reports.view',
                'security.lost_found.manage',
            ],
            default => [],
        };
    }

    public function hasPermission(string $permission): bool
    {
        return $this->status === self::STATUS_ACTIVE && in_array($permission, $this->permissionKeys(), true);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(HotelSecurityShift::class, 'personnel_id');
    }

    public function patrols(): HasMany
    {
        return $this->hasMany(HotelSecurityPatrol::class, 'assigned_personnel_id');
    }

    public function accessCredentials(): HasMany
    {
        return $this->hasMany(HotelSecurityAccessCredential::class, 'personnel_id');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(HotelSecurityIncident::class, 'assigned_personnel_id');
    }
}
