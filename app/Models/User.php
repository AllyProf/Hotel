<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_PLATFORM_OWNER = 'platform_owner';

    public const ROLE_HOTEL_ADMIN = 'hotel_admin';

    public const ROLE_HOTEL_STAFF = 'hotel_staff';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_PENDING_ACTIVATION = 'pending_activation';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_LOCKED = 'locked';

    public const STATUS_ARCHIVED = 'archived';

    /**
     * Privileged fields (role, hotel_id, is_active) are intentionally not fillable.
     * Set them via forceFill()/direct assignment in trusted provisioning paths only.
     */
    protected $fillable = [
        'name',
        'employee_id',
        'first_name',
        'middle_name',
        'last_name',
        'job_title',
        'gender',
        'email',
        'password',
        'hotel_role_id',
        'hotel_department_id',
        'branch_id',
        'phone',
        'phone_country_code',
        'avatar_path',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'invited_at' => 'datetime',
            'last_login_at' => 'datetime',
            'locked_until' => 'datetime',
            'archived_at' => 'datetime',
            'invitation_expires_at' => 'datetime',
            'invitation_sent_at' => 'datetime',
            'invitation_accepted_at' => 'datetime',
            'invitation_revoked_at' => 'datetime',
            'notification_preferences' => 'array',
            'two_factor_enabled' => 'boolean',
        ];
    }

    public function hotelRole(): BelongsTo
    {
        return $this->belongsTo(HotelRole::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(HotelDepartment::class, 'hotel_department_id');
    }

    public function managedDepartments(): HasMany
    {
        return $this->hasMany(HotelDepartment::class, 'manager_user_id');
    }

    public function securityPersonnel(): HasOne
    {
        return $this->hasOne(HotelSecurityPersonnel::class);
    }

    public function accountIsActive(): bool
    {
        if ($this->isArchived()) {
            return false;
        }

        return $this->isPlatformOwner() || ($this->is_active && $this->account_status === self::STATUS_ACTIVE);
    }

    public function isArchived(): bool
    {
        return $this->account_status === self::STATUS_ARCHIVED || $this->archived_at !== null;
    }

    public function displayName(): string
    {
        $parts = array_filter([
            $this->first_name,
            $this->middle_name,
            $this->last_name,
        ], fn ($part) => is_string($part) && trim($part) !== '');

        return $parts !== [] ? implode(' ', $parts) : $this->name;
    }

    public function staffDocuments(): HasMany
    {
        return $this->hasMany(HotelStaffDocument::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function isPlatformOwner(): bool
    {
        return $this->role === self::ROLE_PLATFORM_OWNER;
    }

    public function isHotelAdmin(): bool
    {
        return $this->role === self::ROLE_HOTEL_ADMIN;
    }

    /** Hotel admin / platform owner — full access to ERP workflows (bar recipient, accountant, etc.). */
    public function hasFullHotelAccess(): bool
    {
        return $this->isPlatformOwner() || $this->isHotelAdmin();
    }

    public function isHotelStaff(): bool
    {
        return $this->role === self::ROLE_HOTEL_STAFF;
    }

    public function hasPermission(string $key): bool
    {
        if ($this->isPlatformOwner() || $this->isHotelAdmin()) {
            return true;
        }

        if ($this->hotelRole?->hasPermission($key)) {
            return true;
        }

        if (str_starts_with($key, 'security.')) {
            $personnel = $this->relationLoaded('securityPersonnel')
                ? $this->getRelation('securityPersonnel')
                : $this->securityPersonnel()->first();

            if ($personnel
                && (int) $personnel->hotel_id === (int) $this->hotel_id
                && $personnel->hasPermission($key)) {
                return true;
            }
        }

        // Legacy umbrella: older roles with pms.manage keep full front-office power
        // after finer PMS keys were introduced.
        if (in_array($key, self::pmsActionPermissionKeys(), true)
            && $this->hotelRole?->hasPermission('pms.manage')) {
            return true;
        }

        return false;
    }

    /** @return list<string> */
    public static function pmsActionPermissionKeys(): array
    {
        return [
            'pms.reservations',
            'pms.checkin',
            'pms.checkout',
            'pms.payments',
            'pms.folio',
            'pms.night_audit',
            'pms.cashier_shift',
            'pms.city_ledger',
        ];
    }

    /** @param  list<string>  $keys */
    public function hasAnyPermission(array $keys): bool
    {
        if ($keys === []) {
            return true;
        }

        if ($this->isPlatformOwner() || $this->isHotelAdmin()) {
            return true;
        }

        foreach ($keys as $key) {
            if ($this->hasPermission($key)) {
                return true;
            }
        }

        return false;
    }

    /** @param  list<string>  $keys */
    public function hasAllPermissions(array $keys): bool
    {
        if ($keys === []) {
            return true;
        }

        if ($this->isPlatformOwner() || $this->isHotelAdmin()) {
            return true;
        }

        foreach ($keys as $key) {
            if (! $this->hasPermission($key)) {
                return false;
            }
        }

        return true;
    }

    public function sidebarDesignation(): string
    {
        return match ($this->role) {
            self::ROLE_PLATFORM_OWNER => __('Platform Owner'),
            self::ROLE_HOTEL_ADMIN => __('Hotel Admin'),
            default => __('Hotel Staff'),
        };
    }

    public function avatarUrl(): ?string
    {
        $path = trim((string) ($this->avatar_path ?? ''));
        if ($path === '') {
            return null;
        }

        $path = ltrim(str_replace('\\', '/', $path), '/');
        $base = rtrim(request()->getBasePath(), '/');

        // Prefer public/storage symlink (static file). Fall back to MediaController.
        if (Storage::disk('public')->exists($path)) {
            return $base.'/storage/'.$path;
        }

        return $base.'/media/'.$path;
    }

    public function initials(): string
    {
        $initials = collect(preg_split('/\s+/', trim((string) $this->name)))
            ->filter()
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('');

        return $initials !== '' ? $initials : 'U';
    }
}
