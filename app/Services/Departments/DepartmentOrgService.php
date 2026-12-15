<?php

namespace App\Services\Departments;

use App\Models\Hotel;
use App\Models\HotelDepartment;
use App\Models\HotelGuestServiceRequest;
use App\Models\HotelOpsTask;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use InvalidArgumentException;

class DepartmentOrgService
{
    /**
     * Optional starter templates only — never auto-applied.
     * Hotels create their own departments; call this only when an admin opts in.
     *
     * @return int Number of departments created
     */
    public function seedSuggestedTemplates(Hotel $hotel): int
    {
        $templates = config('hotel_departments.suggested_templates')
            ?: config('hotel_departments.default_catalog', []);
        $created = 0;

        foreach ($templates as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $code = isset($row['code']) ? strtoupper(trim((string) $row['code'])) : null;
            if ($name === '') {
                continue;
            }

            $exists = HotelDepartment::query()
                ->where('hotel_id', $hotel->id)
                ->where(function ($q) use ($row, $name, $code) {
                    $q->whereRaw('LOWER(name) = ?', [Str::lower($name)]);
                    if ($code) {
                        $q->orWhere('code', $code);
                    }
                })
                ->exists();

            if ($exists) {
                continue;
            }

            HotelDepartment::query()->create([
                'hotel_id' => $hotel->id,
                'name' => $name,
                'code' => $code,
                'department_type' => $row['type'] ?? null,
                'is_active' => true,
            ]);
            $created++;
        }

        return $created;
    }

    /** @deprecated Use seedSuggestedTemplates() only when the hotel opts in. */
    public function ensureCatalog(Hotel $hotel): void
    {
        // Intentionally empty — departments are hotel-owned, not hardcoded.
    }

    /** @return Collection<int, HotelDepartment> */
    public function listDepartments(Hotel $hotel, bool $activeOnly = true): Collection
    {
        return HotelDepartment::query()
            ->where('hotel_id', $hotel->id)
            ->when($activeOnly, fn ($q) => $q->where('is_active', true))
            ->with(['manager', 'staff' => fn ($q) => $q->where('role', User::ROLE_HOTEL_STAFF)])
            ->withCount([
                'staff as staff_count' => fn ($q) => $q->where('role', User::ROLE_HOTEL_STAFF),
            ])
            ->orderBy('name')
            ->get();
    }

    /** @param  array{name: string, code?: ?string, department_type?: ?string}  $data */
    public function create(Hotel $hotel, array $data): HotelDepartment
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new InvalidArgumentException(__('Department name is required.'));
        }

        $code = isset($data['code']) && trim((string) $data['code']) !== ''
            ? strtoupper(trim((string) $data['code']))
            : null;

        $this->assertUniqueNameAndCode($hotel, $name, $code);

        return HotelDepartment::query()->create([
            'hotel_id' => $hotel->id,
            'name' => $name,
            'code' => $code,
            'department_type' => $data['department_type'] ?? null,
            'is_active' => true,
        ]);
    }

    /** @param  array{name?: string, code?: ?string, department_type?: ?string, is_active?: bool}  $data */
    public function update(Hotel $hotel, HotelDepartment $department, array $data): HotelDepartment
    {
        abort_unless((int) $department->hotel_id === (int) $hotel->id, 404);

        $name = array_key_exists('name', $data)
            ? trim((string) $data['name'])
            : (string) $department->name;
        if ($name === '') {
            throw new InvalidArgumentException(__('Department name is required.'));
        }

        $code = array_key_exists('code', $data)
            ? (trim((string) ($data['code'] ?? '')) !== '' ? strtoupper(trim((string) $data['code'])) : null)
            : $department->code;

        $this->assertUniqueNameAndCode($hotel, $name, $code, $department->id);

        $department->fill([
            'name' => $name,
            'code' => $code,
            'department_type' => array_key_exists('department_type', $data)
                ? ($data['department_type'] ?: null)
                : $department->department_type,
            'is_active' => array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : $department->is_active,
        ])->save();

        return $department->fresh();
    }

    public function delete(Hotel $hotel, HotelDepartment $department): void
    {
        abort_unless((int) $department->hotel_id === (int) $hotel->id, 404);

        User::query()
            ->where('hotel_id', $hotel->id)
            ->where('hotel_department_id', $department->id)
            ->update(['hotel_department_id' => null]);

        if ((int) $department->manager_user_id > 0) {
            $department->update(['manager_user_id' => null]);
        }

        $department->delete();
    }

    /** @return array<string, mixed> */
    public function hub(Hotel $hotel, HotelDepartment $department): array
    {
        abort_unless((int) $department->hotel_id === (int) $hotel->id, 404);

        $department->load(['manager', 'staff' => fn ($q) => $q
            ->where('role', User::ROLE_HOTEL_STAFF)
            ->with('hotelRole')
            ->orderBy('name')]);

        $type = (string) ($department->department_type ?: '');
        $typeConfig = config('hotel_departments.types.'.$type, []);
        $opsKey = $this->opsDepartmentKeyForType($type);

        $openTasks = HotelOpsTask::query()
            ->where('hotel_id', $hotel->id)
            ->whereNotIn('status', [HotelOpsTask::STATUS_COMPLETED, HotelOpsTask::STATUS_CANCELLED])
            ->when($opsKey, fn ($q) => $q->where('department', $opsKey))
            ->orderByDesc('created_at')
            ->limit(12)
            ->get();

        $openGuestRequests = HotelGuestServiceRequest::query()
            ->where('hotel_id', $hotel->id)
            ->whereNotIn('status', [
                HotelGuestServiceRequest::STATUS_COMPLETED,
                HotelGuestServiceRequest::STATUS_CANCELLED,
            ])
            ->when($opsKey, fn ($q) => $q->where('department', $opsKey))
            ->orderByDesc('created_at')
            ->limit(12)
            ->get();

        $links = [];
        foreach ($typeConfig['links'] ?? [] as $link) {
            if (! empty($link['route']) && \Illuminate\Support\Facades\Route::has($link['route'])) {
                $links[] = [
                    'label' => __($link['label']),
                    'url' => route($link['route']),
                ];
            }
        }

        return [
            'department' => $department,
            'type_label' => __($typeConfig['label'] ?? __('Custom department')),
            'links' => $links,
            'open_tasks' => $openTasks,
            'open_guest_requests' => $openGuestRequests,
            'stats' => [
                'staff' => $department->staff->count(),
                'open_tasks' => $openTasks->count(),
                'open_guest_requests' => $openGuestRequests->count(),
                'has_manager' => $department->manager_user_id ? 1 : 0,
            ],
        ];
    }

    public function assignManager(Hotel $hotel, HotelDepartment $department, ?int $managerUserId): void
    {
        abort_unless((int) $department->hotel_id === (int) $hotel->id, 404);

        if ($managerUserId) {
            $manager = User::query()
                ->where('hotel_id', $hotel->id)
                ->whereKey($managerUserId)
                ->firstOrFail();
            if ((int) $manager->hotel_department_id !== (int) $department->id) {
                $manager->update(['hotel_department_id' => $department->id]);
            }
        }

        $department->update(['manager_user_id' => $managerUserId]);
    }

    public function assignStaff(Hotel $hotel, HotelDepartment $department, array $userIds): void
    {
        abort_unless((int) $department->hotel_id === (int) $hotel->id, 404);

        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));

        User::query()
            ->where('hotel_id', $hotel->id)
            ->where('role', User::ROLE_HOTEL_STAFF)
            ->where('hotel_department_id', $department->id)
            ->whereNotIn('id', $userIds)
            ->update(['hotel_department_id' => null]);

        if ($userIds !== []) {
            User::query()
                ->where('hotel_id', $hotel->id)
                ->where('role', User::ROLE_HOTEL_STAFF)
                ->whereIn('id', $userIds)
                ->update(['hotel_department_id' => $department->id]);
        }
    }

    private function assertUniqueNameAndCode(Hotel $hotel, string $name, ?string $code, ?int $ignoreId = null): void
    {
        $nameTaken = HotelDepartment::query()
            ->where('hotel_id', $hotel->id)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->whereRaw('LOWER(name) = ?', [Str::lower($name)])
            ->exists();

        if ($nameTaken) {
            throw new InvalidArgumentException(__('A department with this name already exists.'));
        }

        if ($code) {
            $codeTaken = HotelDepartment::query()
                ->where('hotel_id', $hotel->id)
                ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
                ->where('code', $code)
                ->exists();

            if ($codeTaken) {
                throw new InvalidArgumentException(__('A department with this code already exists.'));
            }
        }
    }

    private function opsDepartmentKeyForType(string $type): ?string
    {
        $aliases = config('hotel_departments.ops_department_aliases', []);
        foreach ($aliases as $opsKey => $deptType) {
            if ($deptType === $type) {
                return $opsKey;
            }
        }

        return $type !== '' ? $type : null;
    }
}
