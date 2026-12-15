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

class RoleMatrixController extends Controller
{
    public function __construct(
        private HotelRoleService $roles,
        private HotelAuditLogger $audit,
    ) {}

    public function index(): View
    {
        $hotel = auth()->user()->hotel;
        $this->roles->ensureDefaults($hotel);

        $hotelRoles = $hotel->roles()->orderBy('name')->get();
        $permissionGroups = config('hotel_permissions.groups', []);

        return view('hotel.roles.matrix', compact('hotel', 'hotelRoles', 'permissionGroups'));
    }

    public function update(Request $request): RedirectResponse
    {
        $hotel = auth()->user()->hotel;
        $knownPermissions = collect(config('hotel_permissions.groups', []))
            ->flatMap(fn (array $permissions) => array_keys($permissions))
            ->unique()
            ->values()
            ->all();

        $validated = $request->validate([
            'matrix' => ['required', 'array'],
            'matrix.*.role_id' => ['required', 'integer', Rule::exists('hotel_roles', 'id')->where('hotel_id', $hotel->id)],
            'matrix.*.permissions' => ['nullable', 'array'],
            'matrix.*.permissions.*' => ['string', Rule::in($knownPermissions)],
        ]);

        foreach ($validated['matrix'] as $row) {
            $role = $hotel->roles()->findOrFail((int) $row['role_id']);
            $this->authorizeRole($role);
            $permissions = $row['permissions'] ?? [];
            if (array_diff($permissions, $this->roles->assignablePermissionsFor(auth()->user())) !== []) {
                throw ValidationException::withMessages([
                    'matrix' => __('You cannot grant permissions you do not have.'),
                ]);
            }

            $role->update([
                'permissions' => $this->roles->sanitizePermissions($permissions),
            ]);

            $this->audit->log(
                $hotel,
                'role.matrix_updated',
                'Role permissions updated via matrix',
                $role,
                ['permission_count' => count($role->permissionList())],
                HotelAuditEvent::CATEGORY_STAFF,
                $role->name,
            );
        }

        return redirect()
            ->route('hotel.roles.matrix')
            ->with('success', __('Permission matrix saved.'));
    }

    private function authorizeRole(HotelRole $role): void
    {
        $actor = auth()->user();
        abort_unless((int) $role->hotel_id === (int) $actor->hotel_id, 403);
        abort_unless($actor->isHotelAdmin() || $actor->hasPermission('roles.manage'), 403);
        if (! $actor->isHotelAdmin()
            && ($role->is_system || array_diff($role->permissionList(), $this->roles->assignablePermissionsFor($actor)) !== [])) {
            abort(403, __('You cannot modify this role.'));
        }
    }
}