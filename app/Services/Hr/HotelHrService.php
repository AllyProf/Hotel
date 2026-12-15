<?php

namespace App\Services\Hr;

use App\Models\Hotel;
use App\Models\HotelAttendanceEntry;
use App\Models\HotelDepartment;
use App\Models\HotelPmsService;
use App\Models\User;
use App\Services\HotelRoleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class HotelHrService
{
    public function __construct(
        private HotelRoleService $roles,
    ) {}

    /** @param array<string, mixed> $config */
    private function translateConfigLabels(array $config): array
    {
        if (isset($config['title']) && is_string($config['title'])) {
            $config['title'] = __($config['title']);
        }
        if (isset($config['tabs']) && is_array($config['tabs'])) {
            foreach ($config['tabs'] as $k => $label) {
                if (is_string($label)) {
                    $config['tabs'][$k] = __($label);
                }
            }
        }

        return $config;
    }

    /** @return array<string, mixed> */
    public function uiConfig(): array
    {
        return $this->translateConfigLabels(config('hotel_hr', []));
    }

    public function ensureDefaults(Hotel $hotel): void
    {
        $this->roles->ensureDefaults($hotel);
        // Departments are hotel-owned and created by admins — not seeded from a fixed catalog.
    }

    /** @return array<string, mixed> */
    public function filtersFromRequest(Request $request): array
    {
        $tabs = array_keys($this->uiConfig()['tabs'] ?? []);
        $tab = (string) $request->input('tab', 'team');
        if (! in_array($tab, $tabs, true)) {
            $tab = 'team';
        }

        $workDate = $request->input('work_date', now()->format('Y-m-d'));

        return [
            'tab' => $tab,
            'search' => trim((string) $request->input('search', '')),
            'work_date' => $workDate,
            'department_id' => $request->filled('department_id') ? (int) $request->input('department_id') : null,
            'role_id' => $request->filled('role_id') ? (int) $request->input('role_id') : null,
            'account_status' => (string) $request->input('account_status', ''),
        ];
    }

    /** @return array{active: int, inactive: int, pending_activation: int, suspended: int, locked: int, archived: int, departments: int} */
    public function teamStats(Hotel $hotel): array
    {
        $base = User::query()
            ->where('hotel_id', $hotel->id)
            ->where('role', User::ROLE_HOTEL_STAFF);

        $this->applyDepartmentScope($base, $hotel, auth()->user());

        return [
            'active' => (clone $base)->where('account_status', User::STATUS_ACTIVE)->where('is_active', true)->count(),
            'inactive' => (clone $base)
                ->where(fn (Builder $query) => $query
                    ->where('account_status', User::STATUS_INACTIVE)
                    ->where('is_active', false))
                ->count(),
            'pending_activation' => (clone $base)->where('account_status', User::STATUS_PENDING_ACTIVATION)->count(),
            'suspended' => (clone $base)->where('account_status', User::STATUS_SUSPENDED)->count(),
            'locked' => (clone $base)->where('account_status', User::STATUS_LOCKED)->count(),
            'archived' => (clone $base)->where('account_status', User::STATUS_ARCHIVED)->count(),
            'departments' => $this->departments($hotel)->where('is_active', true)->count(),
        ];
    }

    /** @param  array<string, mixed>  $filters */
    public function staffQuery(Hotel $hotel, array $filters)
    {
        $query = User::query()
            ->where('hotel_id', $hotel->id)
            ->where('role', User::ROLE_HOTEL_STAFF)
            ->with(['hotelRole', 'branch', 'department', 'managedDepartments'])
            ->orderBy('name');

        $this->applyDepartmentScope($query, $hotel, auth()->user());

        if (! empty($filters['department_id'])) {
            $query->where('hotel_department_id', $filters['department_id']);
        }

        if (! empty($filters['role_id'])) {
            $query->where('hotel_role_id', $filters['role_id']);
        }

        $allowedStatuses = [
            User::STATUS_ACTIVE,
            User::STATUS_INACTIVE,
            User::STATUS_PENDING_ACTIVATION,
            User::STATUS_SUSPENDED,
            User::STATUS_LOCKED,
            User::STATUS_ARCHIVED,
        ];

        if (! empty($filters['account_status']) && in_array($filters['account_status'], $allowedStatuses, true)) {
            $query->where('account_status', $filters['account_status']);
        } else {
            $query->where('account_status', '!=', User::STATUS_ARCHIVED);
        }

        if ($filters['search'] !== '') {
            $term = '%'.$filters['search'].'%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('employee_id', 'like', $term)
                    ->orWhere('job_title', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term);
            });
        }

        return $query;
    }

    /** @return Collection<int, HotelDepartment> */
    public function departments(Hotel $hotel): Collection
    {
        $query = HotelDepartment::query()
            ->where('hotel_id', $hotel->id)
            ->with(['manager'])
            ->withCount('staff');

        $scope = $this->managedDepartmentIds($hotel, auth()->user());
        if ($scope !== null) {
            $query->whereIn('id', $scope);
        }

        return $query
            ->orderBy('name')
            ->get();
    }

    /** @return list<int>|null Null means hotel-wide access. */
    public function managedDepartmentIds(Hotel $hotel, User $actor): ?array
    {
        if ($actor->isHotelAdmin()) {
            return null;
        }

        return HotelDepartment::query()
            ->where('hotel_id', $hotel->id)
            ->where('manager_user_id', $actor->id)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function assertCanAccessDepartment(Hotel $hotel, User $actor, ?int $departmentId): void
    {
        if ($actor->isHotelAdmin()) {
            return;
        }

        $scope = $this->managedDepartmentIds($hotel, $actor);
        abort_unless($departmentId !== null && in_array($departmentId, $scope ?? [], true), 403);
    }

    public function assertCanAccessStaff(Hotel $hotel, User $actor, User $staff): void
    {
        $this->assertOwns($hotel, (int) $staff->hotel_id);
        if ($actor->isHotelAdmin()) {
            return;
        }

        $this->assertCanAccessDepartment($hotel, $actor, $staff->hotel_department_id);
    }

    /**
     * @param  Builder<User>  $query
     */
    private function applyDepartmentScope(Builder $query, Hotel $hotel, User $actor): void
    {
        $scope = $this->managedDepartmentIds($hotel, $actor);
        if ($scope !== null) {
            $query->whereIn('hotel_department_id', $scope);
        }
    }

    public function createDepartment(Hotel $hotel, string $name, ?int $managerId = null): HotelDepartment
    {
        $name = trim($name);
        if ($name === '') {
            throw new InvalidArgumentException('Department name is required.');
        }

        $manager = $this->departmentManager($hotel, $managerId);

        return HotelDepartment::query()->create([
            'hotel_id' => $hotel->id,
            'manager_user_id' => $manager?->id,
            'name' => $name,
            'is_active' => true,
        ]);
    }

    public function updateDepartment(Hotel $hotel, HotelDepartment $department, array $data): void
    {
        $this->assertOwns($hotel, (int) $department->hotel_id);

        $showInPos = ! empty($data['show_in_pos']);
        $serviceId = $showInPos ? (int) ($data['hotel_pms_service_id'] ?? 0) : 0;
        if ($showInPos) {
            if ($serviceId <= 0) {
                throw new InvalidArgumentException('Select a PMS catalog service for POS.');
            }
            $service = HotelPmsService::query()
                ->where('hotel_id', $hotel->id)
                ->whereKey($serviceId)
                ->first();
            if (! $service || ! $service->is_active || ! $service->showsCatalog()) {
                throw new InvalidArgumentException('Choose an active PMS service with a sellable item catalog.');
            }
        } else {
            $serviceId = null;
        }

        $managerId = array_key_exists('manager_user_id', $data)
            ? (isset($data['manager_user_id']) ? (int) $data['manager_user_id'] : null)
            : $department->manager_user_id;
        $manager = $this->departmentManager($hotel, $managerId);

        $department->update([
            'name' => trim((string) ($data['name'] ?? $department->name)),
            'is_active' => ! empty($data['is_active']),
            'show_in_pos' => $showInPos,
            'hotel_pms_service_id' => $serviceId,
            'manager_user_id' => $manager?->id,
        ]);
    }

    /** @return Collection<int, User> */
    public function departmentManagers(Hotel $hotel): Collection
    {
        return $hotel->users()
            ->where('role', User::ROLE_HOTEL_STAFF)
            ->where('account_status', User::STATUS_ACTIVE)
            ->where('is_active', true)
            ->with('hotelRole')
            ->orderBy('name')
            ->get()
            ->filter(fn (User $user) => $user->hasPermission('staff.manage'))
            ->values();
    }

    private function departmentManager(Hotel $hotel, ?int $managerId): ?User
    {
        if ($managerId === null) {
            return null;
        }

        $manager = $hotel->users()
            ->where('role', User::ROLE_HOTEL_STAFF)
            ->where('account_status', User::STATUS_ACTIVE)
            ->where('is_active', true)
            ->with('hotelRole')
            ->find($managerId);

        if (! $manager || ! $manager->hasPermission('staff.manage')) {
            throw new InvalidArgumentException('Choose an active staff member with staff-management permission.');
        }

        return $manager;
    }

    public function deleteDepartment(Hotel $hotel, HotelDepartment $department): void
    {
        $this->assertOwns($hotel, (int) $department->hotel_id);

        if ($department->staff()->exists()) {
            throw new InvalidArgumentException('Move staff to another department before deleting.');
        }

        $department->delete();
    }

    /** @return list<array{user: User, entry: ?HotelAttendanceEntry}> */
    public function attendanceSheet(Hotel $hotel, string $workDate): array
    {
        $staffQuery = User::query()
            ->where('hotel_id', $hotel->id)
            ->where('role', User::ROLE_HOTEL_STAFF)
            ->where('account_status', User::STATUS_ACTIVE)
            ->where('is_active', true)
            ->with('department')
            ->orderBy('name');

        $this->applyDepartmentScope($staffQuery, $hotel, auth()->user());
        $staff = $staffQuery->get();

        $entries = HotelAttendanceEntry::query()
            ->where('hotel_id', $hotel->id)
            ->whereDate('work_date', $workDate)
            ->get()
            ->keyBy('user_id');

        return $staff->map(fn (User $user) => [
            'user' => $user,
            'entry' => $entries->get($user->id),
        ])->all();
    }

    public function saveAttendance(Hotel $hotel, int $userId, string $workDate, string $status, ?string $notes = null): void
    {
        $allowed = array_keys(config('hotel_hr.attendance_statuses', []));
        if (! in_array($status, $allowed, true)) {
            throw new InvalidArgumentException('Invalid attendance status.');
        }

        $staff = User::query()
            ->where('hotel_id', $hotel->id)
            ->where('role', User::ROLE_HOTEL_STAFF)
            ->findOrFail($userId);

        $this->assertCanAccessStaff($hotel, auth()->user(), $staff);

        HotelAttendanceEntry::query()->updateOrCreate(
            [
                'hotel_id' => $hotel->id,
                'user_id' => $staff->id,
                'work_date' => $workDate,
            ],
            [
                'status' => $status,
                'notes' => trim((string) $notes) ?: null,
                'marked_by' => auth()->id(),
            ]
        );
    }

    private function assertOwns(Hotel $hotel, int $ownerHotelId): void
    {
        if ((int) $hotel->id !== $ownerHotelId) {
            throw new InvalidArgumentException('Record not found.');
        }
    }
}
