<?php

namespace App\Http\Controllers\Hotel;

use App\Auditing\HotelAuditLogger;
use App\Http\Controllers\Controller;
use App\Models\HotelAuditEvent;
use App\Models\HotelRole;
use App\Services\HotelRoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function __construct(
        private HotelRoleService $roles,
        private HotelAuditLogger $audit,
    ) {}

    public function index(): View
    {
        $hotel = auth()->user()->hotel;
        $this->roles->ensureDefaults($hotel);

        $roles = $hotel->roles()->withCount('users')->orderBy('name')->get();
        if (! auth()->user()->isHotelAdmin()) {
            $roles = $roles->filter(fn (HotelRole $role) => $this->canManageRole($role))->values();
        }
        $permissionGroups = config('hotel_permissions.groups', []);

        return view('hotel.roles.index', compact('hotel', 'roles', 'permissionGroups'));
    }

    public function create(): View
    {
        return view('hotel.roles.create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $hotel = auth()->user()->hotel;
        $validated = $this->validateRole($request);
        $this->authorizePermissions($validated['permissions'] ?? []);

        $role = $hotel->roles()->create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'permissions' => $this->roles->sanitizePermissions($validated['permissions'] ?? []),
            'is_system' => false,
        ]);
        $this->audit->log(
            $hotel,
            'role.created',
            'Hotel role created',
            $role,
            ['permission_count' => count($role->permissionList())],
            HotelAuditEvent::CATEGORY_STAFF,
            $role->name,
        );

        return redirect()
            ->route('hotel.roles.index')
            ->with('success', 'Role created successfully.');
    }

    public function edit(HotelRole $role): View
    {
        $this->authorizeRole($role);

        return view('hotel.roles.edit', array_merge($this->formData(), compact('role')));
    }

    public function update(Request $request, HotelRole $role): RedirectResponse
    {
        $this->authorizeRole($role);
        $validated = $this->validateRole($request, $role);
        $this->authorizePermissions($validated['permissions'] ?? []);
        $before = [
            'name' => $role->name,
            'description' => $role->description,
            'permissions' => $role->permissionList(),
        ];

        $role->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'permissions' => $this->roles->sanitizePermissions($validated['permissions'] ?? []),
        ]);
        $changed = collect(array_keys($before))
            ->filter(fn (string $key) => $before[$key] !== ($key === 'permissions' ? $role->permissionList() : $role->{$key}))
            ->values()
            ->all();
        if ($changed !== []) {
            $this->audit->log(
                (int) $role->hotel_id,
                'role.updated',
                'Hotel role updated',
                $role,
                ['changed_fields' => $changed, 'permission_count' => count($role->permissionList())],
                HotelAuditEvent::CATEGORY_STAFF,
                $role->name,
            );
        }

        return redirect()
            ->route('hotel.roles.index')
            ->with('success', 'Role updated successfully. Sidebar access now matches these permissions.');
    }

    public function reset(HotelRole $role): RedirectResponse
    {
        $this->authorizeRole($role);
        $before = $role->permissionList();
        $this->roles->resetSystemRole($role);
        $this->audit->log(
            (int) $role->hotel_id,
            'role.reset',
            'System role permissions restored to defaults',
            $role,
            [
                'changed' => $before !== $role->permissionList(),
                'permission_count' => count($role->permissionList()),
            ],
            HotelAuditEvent::CATEGORY_STAFF,
            $role->name,
        );

        return redirect()
            ->route('hotel.roles.edit', $role)
            ->with('success', 'System role permissions restored to defaults.');
    }

    public function destroy(HotelRole $role): RedirectResponse
    {
        $this->authorizeRole($role);

        if ($role->is_system) {
            return redirect()
                ->route('hotel.roles.index')
                ->with('error', 'System roles cannot be deleted.');
        }

        if ($role->users()->exists()) {
            return redirect()
                ->route('hotel.roles.index')
                ->with('error', 'Remove staff assigned to this role before deleting it.');
        }

        $hotelId = (int) $role->hotel_id;
        $roleName = $role->name;
        $role->delete();
        $this->audit->log(
            $hotelId,
            'role.deleted',
            'Hotel role deleted',
            $role,
            [],
            HotelAuditEvent::CATEGORY_STAFF,
            $roleName,
        );

        return redirect()
            ->route('hotel.roles.index')
            ->with('success', 'Role deleted successfully.');
    }

    /** @return array<string, mixed> */
    private function formData(): array
    {
        $allowed = $this->roles->assignablePermissionsFor(auth()->user());
        $permissionGroups = collect(config('hotel_permissions.groups', []))
            ->map(fn (array $permissions) => array_intersect_key($permissions, array_flip($allowed)))
            ->filter(fn (array $permissions) => $permissions !== [])
            ->all();

        return [
            'permissionGroups' => $permissionGroups,
        ];
    }

    /** @return array<string, mixed> */
    private function validateRole(Request $request, ?HotelRole $role = null): array
    {
        $hotelId = auth()->user()->hotel_id;

        $knownPermissions = collect(config('hotel_permissions.groups', []))
            ->flatMap(fn (array $permissions) => array_keys($permissions))
            ->unique()
            ->values()
            ->all();

        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('hotel_roles', 'name')->where('hotel_id', $hotelId)->ignore($role?->id),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'max:120', Rule::in($knownPermissions)],
        ]);
    }

    private function authorizeRole(HotelRole $role): void
    {
        $actor = auth()->user();
        abort_unless($role->hotel_id === $actor->hotel_id, 403);
        abort_unless($this->canManageRole($role), 403, __('You cannot modify this role or its assignments.'));
    }

    private function canManageRole(HotelRole $role): bool
    {
        $actor = auth()->user();
        if ($role->hotel_id !== $actor->hotel_id) {
            return false;
        }

        if ($actor->isHotelAdmin()) {
            return true;
        }

        if ($role->is_system
            || array_diff($role->permissionList(), $this->roles->assignablePermissionsFor($actor)) !== []) {
            return false;
        }

        $departmentIds = $actor->managedDepartments()
            ->where('hotel_id', $actor->hotel_id)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $users = $role->users()->where('hotel_id', $actor->hotel_id);
        if ($departmentIds === []) {
            return ! $users->exists();
        }

        return ! $users->where(function ($query) use ($departmentIds) {
            $query->whereNull('hotel_department_id')
                ->orWhereNotIn('hotel_department_id', $departmentIds);
        })->exists();
    }

    /**
     * @param  list<string>  $permissions
     */
    private function authorizePermissions(array $permissions): void
    {
        if (array_diff($permissions, $this->roles->assignablePermissionsFor(auth()->user())) !== []) {
            throw ValidationException::withMessages([
                'permissions' => __('You cannot grant permissions you do not have.'),
            ]);
        }
    }
}
