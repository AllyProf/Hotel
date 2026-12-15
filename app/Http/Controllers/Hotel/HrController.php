<?php

namespace App\Http\Controllers\Hotel;

use App\Auditing\HotelAuditLogger;
use App\Http\Controllers\Controller;
use App\Models\HotelAuditEvent;
use App\Models\HotelDepartment;
use App\Models\HotelLeaveRequest;
use App\Services\Hr\HotelHrService;
use App\Services\Hr\LeaveRequestService;
use App\Services\Pos\PosOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HrController extends Controller
{
    public function __construct(
        private HotelHrService $hr,
        private PosOrderService $pos,
        private HotelAuditLogger $audit,
        private LeaveRequestService $leave,
    ) {}

    public function index(Request $request): View
    {
        $hotel = auth()->user()->hotel()->firstOrFail();
        $this->hr->ensureDefaults($hotel);

        $filters = $this->hr->filtersFromRequest($request);
        $ui = $this->hr->uiConfig();
        $tab = $filters['tab'];

        $payload = match ($tab) {
            'departments' => [
                'departments' => $this->hr->departments($hotel),
                'posCatalogServices' => $this->pos->catalogServicesForPosLink($hotel),
                'departmentManagers' => $this->hr->departmentManagers($hotel),
            ],
            'roles' => [
                'roles' => $hotel->roles()->withCount('users')->orderBy('name')->get(),
            ],
            'attendance' => [
                'attendance' => $this->hr->attendanceSheet($hotel, $filters['work_date']),
            ],
            'leave' => [
                'leave_requests' => $this->leave->listForHotel($hotel, 'all'),
            ],
            default => [
                'staff' => $this->hr->staffQuery($hotel, $filters)->paginate(15)->withQueryString(),
            ],
        };

        return view('hotel.erp.hr.index', [
            'hotel' => $hotel,
            'ui' => $ui,
            'filters' => $filters,
            'stats' => $this->hr->teamStats($hotel),
            'departments' => $this->hr->departments($hotel),
            'payload' => $payload,
            'attendanceStatuses' => $ui['attendance_statuses'] ?? [],
            'canManageStaff' => auth()->user()->hasPermission('staff.manage'),
            'isHotelAdmin' => auth()->user()->isHotelAdmin(),
        ]);
    }

    public function storeDepartment(Request $request): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->firstOrFail();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'manager_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('hotel_id', $hotel->id),
            ],
        ]);

        try {
            $department = $this->hr->createDepartment(
                $hotel,
                $data['name'],
                isset($data['manager_user_id']) ? (int) $data['manager_user_id'] : null,
            );
        } catch (\InvalidArgumentException $e) {
            return back()->with('warning', $e->getMessage());
        }

        $this->audit->log(
            $hotel,
            'department.created',
            'HR department created',
            $department,
            ['manager_user_id' => $department->manager_user_id],
            HotelAuditEvent::CATEGORY_STAFF,
            $department->name,
        );

        return redirect()
            ->route('hotel.hr.index', ['tab' => 'departments'])
            ->with('success', 'Department added.');
    }

    public function updateDepartment(Request $request, HotelDepartment $department): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->firstOrFail();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
            'show_in_pos' => ['nullable', 'boolean'],
            'hotel_pms_service_id' => ['nullable', 'integer'],
            'manager_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('hotel_id', $hotel->id),
            ],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['show_in_pos'] = $request->boolean('show_in_pos');
        $data['hotel_pms_service_id'] = $request->input('hotel_pms_service_id');
        $data['manager_user_id'] = $request->filled('manager_user_id') ? (int) $request->input('manager_user_id') : null;

        $before = [
            'name' => $department->name,
            'is_active' => $department->is_active,
            'manager_user_id' => $department->manager_user_id,
            'show_in_pos' => $department->show_in_pos,
            'hotel_pms_service_id' => $department->hotel_pms_service_id,
        ];
        try {
            $this->hr->updateDepartment($hotel, $department, $data);
        } catch (\InvalidArgumentException $e) {
            return back()->with('warning', $e->getMessage());
        }

        $department->refresh();
        $changed = collect(array_keys($before))
            ->filter(fn (string $key) => (string) ($before[$key] ?? '') !== (string) ($department->{$key} ?? ''))
            ->values()
            ->all();
        if ($changed !== []) {
            $this->audit->log(
                $hotel,
                'department.updated',
                'HR department updated',
                $department,
                [
                    'changed_fields' => $changed,
                    'manager_user_id' => $department->manager_user_id,
                ],
                HotelAuditEvent::CATEGORY_STAFF,
                $department->name,
            );
        }

        return redirect()
            ->route('hotel.hr.index', ['tab' => 'departments'])
            ->with('success', 'Department updated.');
    }

    public function destroyDepartment(HotelDepartment $department): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->firstOrFail();

        try {
            $this->hr->deleteDepartment($hotel, $department);
        } catch (\InvalidArgumentException $e) {
            return back()->with('warning', $e->getMessage());
        }

        $this->audit->log(
            $hotel,
            'department.deleted',
            'HR department removed',
            $department,
            ['manager_user_id' => $department->manager_user_id],
            HotelAuditEvent::CATEGORY_STAFF,
            $department->name,
        );

        return redirect()
            ->route('hotel.hr.index', ['tab' => 'departments'])
            ->with('success', 'Department removed.');
    }

    public function storeAttendance(Request $request): RedirectResponse
    {
        $hotel = auth()->user()->hotel()->firstOrFail();

        $data = $request->validate([
            'work_date' => ['required', 'date'],
            'user_id' => ['required', 'integer'],
            'status' => ['required', 'string', 'max:16'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->hr->saveAttendance(
                $hotel,
                (int) $data['user_id'],
                $data['work_date'],
                $data['status'],
                $data['notes'] ?? null,
            );
        } catch (\InvalidArgumentException $e) {
            return back()->with('warning', $e->getMessage());
        }

        return redirect()
            ->route('hotel.hr.index', [
                'tab' => 'attendance',
                'work_date' => $data['work_date'],
            ])
            ->with('success', 'Attendance saved.');
    }

    public function storeLeave(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->hasAnyPermission(['hr.leave.apply', 'hr.manage']), 403);
        $hotel = auth()->user()->hotel()->firstOrFail();
        $data = $request->validate([
            'leave_type' => ['required', 'string', 'max:48'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $this->leave->apply($hotel, auth()->user(), $data);
        } catch (\InvalidArgumentException $e) {
            return back()->with('warning', $e->getMessage());
        }

        return redirect()->route('hotel.hr.index', ['tab' => 'leave'])->with('success', 'Leave request submitted.');
    }

    public function approveLeave(HotelLeaveRequest $leaveRequest): RedirectResponse
    {
        abort_unless(auth()->user()->hasAnyPermission(['hr.leave.approve', 'hr.manage']), 403);
        $hotel = auth()->user()->hotel()->firstOrFail();
        $this->leave->approveDirect($hotel, $leaveRequest, auth()->user());

        return back()->with('success', 'Leave approved.');
    }

    public function rejectLeave(Request $request, HotelLeaveRequest $leaveRequest): RedirectResponse
    {
        abort_unless(auth()->user()->hasAnyPermission(['hr.leave.approve', 'hr.manage']), 403);
        $hotel = auth()->user()->hotel()->firstOrFail();
        $this->leave->rejectDirect($hotel, $leaveRequest, auth()->user(), $request->input('review_notes'));

        return back()->with('success', 'Leave rejected.');
    }
}
