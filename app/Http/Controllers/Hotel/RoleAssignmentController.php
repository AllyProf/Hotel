<?php

namespace App\Http\Controllers\Hotel;

use App\Auditing\HotelAuditLogger;
use App\Http\Controllers\Controller;
use App\Models\HotelAuditEvent;
use App\Models\HotelRole;
use App\Models\User;
use App\Services\Hr\HotelHrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleAssignmentController extends Controller
{
    public function __construct(
        private HotelHrService $hr,
        private HotelAuditLogger $audit,
    ) {}

    public function index(Request $request): View
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        $this->hr->ensureDefaults($hotel);

        $staff = User::query()
            ->where('hotel_id', $hotel->id)
            ->where('role', User::ROLE_HOTEL_STAFF)
            ->where('account_status', '!=', User::STATUS_ARCHIVED)
            ->with('hotelRole')
            ->orderBy('name')
            ->get();

        $roles = $hotel->roles()->orderBy('name')->get();

        return view('hotel.roles.assignments', compact('hotel', 'staff', 'roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('staff.manage') || auth()->user()->isHotelAdmin(), 403);
        $hotel = auth()->user()->hotel()->firstOrFail();

        $validated = $request->validate([
            'hotel_role_id' => [
                'required',
                'integer',
                Rule::exists('hotel_roles', 'id')->where('hotel_id', $hotel->id),
            ],
            'staff_ids' => ['required', 'array', 'min:1'],
            'staff_ids.*' => ['integer', Rule::exists('users', 'id')->where('hotel_id', $hotel->id)],
        ]);

        $role = HotelRole::query()->findOrFail((int) $validated['hotel_role_id']);
        $updated = 0;

        User::query()
            ->where('hotel_id', $hotel->id)
            ->where('role', User::ROLE_HOTEL_STAFF)
            ->whereIn('id', $validated['staff_ids'])
            ->each(function (User $member) use ($role, $hotel, &$updated) {
                $this->hr->assertCanAccessStaff($hotel, auth()->user(), $member);
                $member->forceFill(['hotel_role_id' => $role->id])->save();
                $updated++;
            });

        $this->audit->log(
            $hotel,
            'staff.roles_bulk_assigned',
            'Bulk role assignment',
            $role,
            ['role_id' => $role->id, 'staff_count' => $updated],
            HotelAuditEvent::CATEGORY_STAFF,
            $role->name,
        );

        return redirect()
            ->route('hotel.roles.assignments')
            ->with('success', __(':count staff updated.', ['count' => $updated]));
    }
}