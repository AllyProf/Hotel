<?php

namespace App\Http\Controllers\Hotel;

use App\Http\Controllers\Controller;
use App\Models\HotelDepartment;
use App\Models\User;
use App\Services\Departments\DepartmentOrgService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class DepartmentHubController extends Controller
{
    public function __construct(private DepartmentOrgService $departments) {}

    public function index(): View
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        $list = $this->departments->listDepartments($hotel);
        $canManage = auth()->user()->hasAnyPermission(['hr.manage', 'staff.manage']) || auth()->user()->isHotelAdmin();

        return view('hotel.departments.index', [
            'hotel' => $hotel,
            'departments' => $list,
            'types' => config('hotel_departments.types', []),
            'canManage' => $canManage,
            'hasSuggestedTemplates' => config('hotel_departments.suggested_templates', []) !== [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        $this->assertCanManage();

        $validated = $this->validateDepartment($request);

        try {
            $this->departments->create($hotel, $validated);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('hotel.departments.index')
            ->with('success', __('Department created.'));
    }

    public function seedTemplates(): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        $this->assertCanManage();

        $created = $this->departments->seedSuggestedTemplates($hotel);

        return redirect()
            ->route('hotel.departments.index')
            ->with('success', $created > 0
                ? __(':count suggested department(s) added. Rename or remove any you do not need.', ['count' => $created])
                : __('No new suggested departments were added (names or codes already exist).'));
    }

    public function update(Request $request, HotelDepartment $department): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        $this->assertCanManage();
        abort_unless((int) $department->hotel_id === (int) $hotel->id, 404);

        $validated = $this->validateDepartment($request);
        $validated['is_active'] = $request->boolean('is_active', true);

        try {
            $this->departments->update($hotel, $department, $validated);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('hotel.departments.show', $department)
            ->with('success', __('Department updated.'));
    }

    public function destroy(HotelDepartment $department): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        $this->assertCanManage();
        abort_unless((int) $department->hotel_id === (int) $hotel->id, 404);

        $this->departments->delete($hotel, $department);

        return redirect()
            ->route('hotel.departments.index')
            ->with('success', __('Department removed. Staff were unassigned from it.'));
    }

    public function show(HotelDepartment $department): View
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        $hub = $this->departments->hub($hotel, $department);

        $assignableStaff = User::query()
            ->where('hotel_id', $hotel->id)
            ->where('role', User::ROLE_HOTEL_STAFF)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'hotel_department_id']);

        return view('hotel.departments.show', array_merge($hub, [
            'hotel' => $hotel,
            'assignableStaff' => $assignableStaff,
            'types' => config('hotel_departments.types', []),
            'canManage' => auth()->user()->hasAnyPermission(['hr.manage', 'staff.manage', 'roles.manage'])
                || auth()->user()->isHotelAdmin(),
        ]));
    }

    public function updateManager(Request $request, HotelDepartment $department): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        abort_unless(
            auth()->user()->hasAnyPermission(['hr.manage', 'staff.manage']) || auth()->user()->isHotelAdmin(),
            403
        );

        $data = $request->validate([
            'manager_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $this->departments->assignManager(
            $hotel,
            $department,
            isset($data['manager_user_id']) ? (int) $data['manager_user_id'] : null
        );

        return back()->with('success', __('Department manager updated.'));
    }

    public function syncStaff(Request $request, HotelDepartment $department): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        abort_unless(
            auth()->user()->hasAnyPermission(['hr.manage', 'staff.manage']) || auth()->user()->isHotelAdmin(),
            403
        );

        $data = $request->validate([
            'staff_ids' => ['nullable', 'array'],
            'staff_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $this->departments->assignStaff($hotel, $department, $data['staff_ids'] ?? []);

        return back()->with('success', __('Department staff updated.'));
    }

    /** @return array{name: string, code: ?string, department_type: ?string} */
    private function validateDepartment(Request $request): array
    {
        $typeKeys = array_keys(config('hotel_departments.types', []));
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:16'],
            'department_type' => ['nullable', 'string', 'max:64', Rule::in($typeKeys)],
        ]);

        return [
            'name' => $validated['name'],
            'code' => $validated['code'] ?? null,
            'department_type' => $validated['department_type'] ?? null,
        ];
    }

    private function assertCanManage(): void
    {
        abort_unless(
            auth()->user()->hasAnyPermission(['hr.manage', 'staff.manage']) || auth()->user()->isHotelAdmin(),
            403
        );
    }
}
