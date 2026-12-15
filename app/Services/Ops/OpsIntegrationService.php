<?php

namespace App\Services\Ops;

use App\Models\CmReservation;
use App\Models\Hotel;
use App\Models\HotelGuestServiceRequest;
use App\Models\HotelHousekeepingTask;
use App\Models\HotelLeaveRequest;
use App\Models\HotelMaintenanceOrder;
use App\Models\HotelOpsTask;
use App\Models\HotelPmSchedule;
use App\Models\HotelPosOrder;
use App\Models\HotelRoomUnit;
use App\Services\Erp\HousekeepingMaintenanceService;
use Illuminate\Support\Facades\DB;

class OpsIntegrationService
{
    public function afterCheckout(Hotel $hotel, ?array $unitIds = null): void
    {
        $hk = app(HousekeepingMaintenanceService::class);
        $hk->syncDirtyRoomTasks($hotel);

        $unitIds = $unitIds !== null ? array_values(array_filter(array_map('intval', $unitIds))) : null;

        $tasks = HotelHousekeepingTask::query()
            ->where('hotel_id', $hotel->id)
            ->where('status', '!=', HotelHousekeepingTask::STATUS_COMPLETED)
            ->where('priority', '!=', 'rush')
            ->when($unitIds !== null, fn ($q) => $q->whereIn('hotel_room_unit_id', $unitIds))
            ->with(['roomUnit.roomType'])
            ->get();

        foreach ($tasks as $task) {
            $unit = $task->roomUnit;
            if (! $unit || $unit->status !== HotelRoomUnit::STATUS_DIRTY) {
                continue;
            }

            if ($this->unitHasArrivalToday($hotel, $unit)) {
                $task->update(['priority' => 'rush']);
            }
        }

        app(OpsNotificationService::class)->notifyAudience(
            $hotel,
            'housekeeping',
            'checkout_dirty',
            __('Rooms dirty after checkout'),
            __('Housekeeping tasks were queued from guest departures.'),
            ['link_route' => 'hotel.maintenance-hk.index'],
        );
    }

    public function afterInspectionPassed(Hotel $hotel, HotelHousekeepingTask $task): void
    {
        app(OpsNotificationService::class)->notifyUsersWithPermission(
            $hotel,
            ['pms.checkin', 'pms.view', 'pms.manage'],
            'room_ready',
            __('Room :room ready for occupancy', ['room' => $task->room_no]),
            __('Inspection passed — room may be sold or assigned.'),
            [
                'source_type' => HotelHousekeepingTask::class,
                'source_id' => $task->id,
                'link_route' => 'hotel.room-view',
            ],
        );
    }

    public function afterInspectionFailed(Hotel $hotel, HotelHousekeepingTask $task): void
    {
        app(OpsNotificationService::class)->notifyAudience(
            $hotel,
            'housekeeping',
            'inspection_failed',
            __('Re-clean required: :room', ['room' => $task->room_no]),
            __('Inspection failed — room returned to dirty status.'),
            [
                'source_type' => HotelHousekeepingTask::class,
                'source_id' => $task->id,
                'link_route' => 'hotel.maintenance-hk.index',
            ],
        );
    }

    public function afterMaintenanceBlocksRoom(Hotel $hotel, HotelMaintenanceOrder $order): void
    {
        if (! $order->blocks_room) {
            return;
        }

        app(OpsNotificationService::class)->notifyUsersWithPermission(
            $hotel,
            ['pms.checkin', 'pms.view', 'pms.manage'],
            'room_ooo',
            __('Room :room out of order', ['room' => $order->room_no ?: __('—')]),
            $order->title,
            [
                'source_type' => HotelMaintenanceOrder::class,
                'source_id' => $order->id,
                'link_route' => 'hotel.maintenance-hk.index',
            ],
        );
    }

    public function afterGuestServiceCreated(Hotel $hotel, HotelGuestServiceRequest $request): void
    {
        $department = trim((string) ($request->department ?? ''));
        $byType = config('hotel_guest_services.department_by_type', []);

        if ($department === '' && isset($byType[$request->request_type])) {
            $department = (string) $byType[$request->request_type];
            $request->update(['department' => $department]);
        }

        $createFor = config('hotel_guest_services.create_ops_task_for', []);
        if (in_array($request->request_type, $createFor, true)) {
            $exists = HotelOpsTask::query()
                ->where('hotel_id', $hotel->id)
                ->where('source_type', HotelGuestServiceRequest::class)
                ->where('source_id', $request->id)
                ->where('status', '!=', HotelOpsTask::STATUS_COMPLETED)
                ->exists();

            if (! $exists) {
                app(OpsTaskService::class)->create($hotel, [
                    'title' => $request->reference.' — '.$request->title,
                    'description' => $request->description,
                    'department' => $department !== '' ? $department : 'front_desk',
                    'priority' => $request->priority === 'urgent' ? 'urgent' : 'normal',
                    'due_at' => $request->due_at,
                    'source_type' => HotelGuestServiceRequest::class,
                    'source_id' => $request->id,
                ]);
            }
        }

        $audience = $this->departmentAudience($department);

        app(OpsNotificationService::class)->notifyAudience(
            $hotel,
            $audience,
            'guest_service',
            __('Guest request: :title', ['title' => $request->title]),
            $request->description,
            [
                'source_type' => HotelGuestServiceRequest::class,
                'source_id' => $request->id,
                'link_route' => 'hotel.guest-services.index',
            ],
        );
    }

    public function afterGuestServiceCompleted(Hotel $hotel, HotelGuestServiceRequest $request): void
    {
        HotelOpsTask::query()
            ->where('hotel_id', $hotel->id)
            ->where('source_type', HotelGuestServiceRequest::class)
            ->where('source_id', $request->id)
            ->whereNotIn('status', [HotelOpsTask::STATUS_COMPLETED, HotelOpsTask::STATUS_CANCELLED])
            ->update([
                'status' => HotelOpsTask::STATUS_COMPLETED,
                'completed_at' => now(),
                'completion_notes' => __('Auto-completed with guest service request.'),
            ]);
    }

    public function afterKitchenReady(Hotel $hotel, HotelPosOrder $order): void
    {
        $notifier = app(OpsNotificationService::class);
        $title = __('Order :no ready to serve', ['no' => $order->order_no ?: '#'.$order->id]);
        $body = __('Kitchen marked order ready for service.');

        if ($order->waiter_user_id) {
            $notifier->notify($hotel, [
                'user_id' => $order->waiter_user_id,
                'type' => 'kitchen_ready',
                'title' => $title,
                'body' => $body,
                'source_type' => HotelPosOrder::class,
                'source_id' => $order->id,
                'link_route' => 'hotel.pos.index',
            ]);
        } else {
            $notifier->notifyAudience(
                $hotel,
                'f_and_b',
                'kitchen_ready',
                $title,
                $body,
                [
                    'source_type' => HotelPosOrder::class,
                    'source_id' => $order->id,
                    'link_route' => 'hotel.pos.index',
                ],
            );
        }

        $exists = HotelOpsTask::query()
            ->where('hotel_id', $hotel->id)
            ->where('source_type', HotelPosOrder::class)
            ->where('source_id', $order->id)
            ->where('status', '!=', HotelOpsTask::STATUS_COMPLETED)
            ->exists();

        if (! $exists) {
            app(OpsTaskService::class)->create($hotel, [
                'title' => __('Serve order #:id', ['id' => $order->order_no ?: $order->id]),
                'department' => 'f_and_b',
                'priority' => 'high',
                'source_type' => HotelPosOrder::class,
                'source_id' => $order->id,
            ]);
        }
    }

    public function afterLowStock(Hotel $hotel, string $itemLabel, string $department = 'stores'): void
    {
        $taskTitle = __('Reorder: :item', ['item' => $itemLabel]);
        $today = now()->toDateString();

        $dup = HotelOpsTask::query()
            ->where('hotel_id', $hotel->id)
            ->where('title', $taskTitle)
            ->whereDate('created_at', $today)
            ->whereNotIn('status', [HotelOpsTask::STATUS_COMPLETED, HotelOpsTask::STATUS_CANCELLED])
            ->exists();

        if ($dup) {
            return;
        }

        app(OpsTaskService::class)->create($hotel, [
            'title' => $taskTitle,
            'department' => in_array($department, ['procurement', 'stores'], true) ? $department : 'stores',
            'priority' => 'high',
        ]);

        app(OpsNotificationService::class)->notifyUsersWithPermission(
            $hotel,
            ['stores.view', 'stores.manage'],
            'low_stock',
            $taskTitle,
            __('Bar inventory below reorder level.'),
            ['link_route' => 'hotel.bar.index'],
        );
    }

    public function syncOverduePmToWorkOrders(Hotel $hotel): int
    {
        $today = now()->toDateString();
        $created = 0;
        $hk = app(HousekeepingMaintenanceService::class);

        $schedules = HotelPmSchedule::query()
            ->where('hotel_id', $hotel->id)
            ->where('status', HotelPmSchedule::STATUS_ACTIVE)
            ->whereNotNull('next_due_on')
            ->where('next_due_on', '<', $today)
            ->with('asset')
            ->get();

        foreach ($schedules as $schedule) {
            if ($this->pmScheduleHasOpenOrder($hotel, $schedule)) {
                continue;
            }

            $hk->createMaintenanceOrder($hotel, [
                'title' => __('PM: :title', ['title' => $schedule->title]),
                'description' => __('Auto work order from PM schedule #:id (asset #:asset).', [
                    'id' => $schedule->id,
                    'asset' => $schedule->hotel_asset_id,
                ]),
                'category' => $schedule->category ?: 'preventive',
                'priority' => 'high',
                'blocks_room' => false,
            ]);

            $created++;
        }

        if ($created > 0) {
            app(OpsNotificationService::class)->notifyAudience(
                $hotel,
                'maintenance',
                'pm_overdue',
                __(':count overdue PM schedule(s) synced', ['count' => $created]),
                __('New maintenance work orders were created.'),
                ['link_route' => 'hotel.maintenance-hk.index'],
            );
        }

        return $created;
    }

    public function prioritizeArrivalRooms(Hotel $hotel): void
    {
        $unitIds = $this->arrivalUnitIdsToday($hotel);
        if ($unitIds === []) {
            return;
        }

        HotelHousekeepingTask::query()
            ->where('hotel_id', $hotel->id)
            ->whereIn('hotel_room_unit_id', $unitIds)
            ->where('status', '!=', HotelHousekeepingTask::STATUS_COMPLETED)
            ->where('priority', '!=', 'rush')
            ->update(['priority' => 'rush']);
    }

    public function closePendingLeaveApprovals(Hotel $hotel, HotelLeaveRequest $leave, string $outcome): void
    {
        $status = $outcome === 'approved'
            ? \App\Models\HotelOpsApproval::STATUS_APPROVED
            : \App\Models\HotelOpsApproval::STATUS_REJECTED;

        DB::table('hotel_ops_approvals')
            ->where('hotel_id', $hotel->id)
            ->where('approval_type', \App\Models\HotelOpsApproval::TYPE_LEAVE)
            ->where('subject_type', HotelLeaveRequest::class)
            ->where('subject_id', $leave->id)
            ->where('status', \App\Models\HotelOpsApproval::STATUS_PENDING)
            ->update([
                'status' => $status,
                'reviewed_at' => now(),
            ]);

        if ($outcome === 'approved') {
            app(OpsNotificationService::class)->notifyAudience(
                $hotel,
                'management',
                'staff_leave',
                __('Staff leave approved'),
                __('Leave coverage may be affected :from – :to.', [
                    'from' => optional($leave->starts_on)->format('d/m/Y') ?: '—',
                    'to' => optional($leave->ends_on)->format('d/m/Y') ?: '—',
                ]),
                [
                    'source_type' => HotelLeaveRequest::class,
                    'source_id' => $leave->id,
                    'link_route' => 'hotel.hr.index',
                ],
            );
        }
    }

    public function afterSecurityIncident(Hotel $hotel, \App\Models\HotelSecurityIncident $incident): void
    {
        app(OpsNotificationService::class)->notifyUsersWithPermission(
            $hotel,
            ['security.view', 'security.incidents.manage', 'dashboard.view'],
            'security_incident',
            __('Security incident: :no', ['no' => $incident->incident_no]),
            $incident->title,
            [
                'source_type' => \App\Models\HotelSecurityIncident::class,
                'source_id' => $incident->id,
                'link_route' => 'hotel.security.incidents.index',
            ],
        );

        if (in_array((string) $incident->severity, ['critical', 'high'], true)) {
            app(OpsTaskService::class)->create($hotel, [
                'title' => __('Investigate security incident :no', ['no' => $incident->incident_no]),
                'description' => $incident->title,
                'department' => 'security',
                'priority' => $incident->severity === 'critical' ? 'urgent' : 'high',
                'source_type' => \App\Models\HotelSecurityIncident::class,
                'source_id' => $incident->id,
            ]);
        }
    }

    public function afterNightAuditClosed(Hotel $hotel, string $businessDate): void
    {
        $this->prioritizeArrivalRooms($hotel);
        app(HousekeepingMaintenanceService::class)->syncDirtyRoomTasks($hotel);

        app(OpsNotificationService::class)->notifyAudience(
            $hotel,
            'management',
            'night_audit_closed',
            __('Night audit closed for :date', ['date' => $businessDate]),
            __('Morning handover ready — review arrivals, dirty rooms, and pending approvals.'),
            ['link_route' => 'hotel.dashboard'],
        );

        app(OpsNotificationService::class)->notifyAudience(
            $hotel,
            'housekeeping',
            'morning_hk',
            __('Morning HK priorities updated'),
            __('Arrival rooms were marked rush where applicable.'),
            ['link_route' => 'hotel.maintenance-hk.index'],
        );
    }

    public function afterGuestServiceAssigned(Hotel $hotel, HotelGuestServiceRequest $request): void
    {
        if (! $request->assigned_to) {
            return;
        }

        HotelOpsTask::query()
            ->where('hotel_id', $hotel->id)
            ->where('source_type', HotelGuestServiceRequest::class)
            ->where('source_id', $request->id)
            ->whereNotIn('status', [HotelOpsTask::STATUS_COMPLETED, HotelOpsTask::STATUS_CANCELLED])
            ->update([
                'assigned_to' => $request->assigned_to,
                'status' => HotelOpsTask::STATUS_IN_PROGRESS,
            ]);

        app(OpsNotificationService::class)->notify($hotel, [
            'user_id' => $request->assigned_to,
            'type' => 'guest_service_assigned',
            'title' => __('Assigned: :title', ['title' => $request->title]),
            'body' => $request->reference,
            'source_type' => HotelGuestServiceRequest::class,
            'source_id' => $request->id,
            'link_route' => 'hotel.guest-services.index',
        ]);
    }

    private function pmScheduleHasOpenOrder(Hotel $hotel, HotelPmSchedule $schedule): bool
    {
        $needleId = (string) $schedule->id;
        $needleAsset = (string) $schedule->hotel_asset_id;

        return HotelMaintenanceOrder::query()
            ->where('hotel_id', $hotel->id)
            ->whereNotIn('status', [
                HotelMaintenanceOrder::STATUS_COMPLETED,
                HotelMaintenanceOrder::STATUS_CANCELLED,
            ])
            ->where(function ($q) use ($needleId, $needleAsset) {
                $q->where('title', 'like', '%#'.$needleId.'%')
                    ->orWhere('description', 'like', '%schedule #'.$needleId.'%')
                    ->orWhere('description', 'like', '%#'.$needleId.'%')
                    ->orWhere('description', 'like', '%asset #'.$needleAsset.'%');
            })
            ->exists();
    }

    /** @return list<int> */
    private function arrivalUnitIdsToday(Hotel $hotel): array
    {
        $today = now()->toDateString();
        $ids = [];

        $arrivals = CmReservation::query()
            ->where('hotel_id', $hotel->id)
            ->where('status', '!=', CmReservation::STATUS_CANCELLED)
            ->whereDate('checkin', $today)
            ->get();

        foreach ($arrivals as $reservation) {
            foreach ($reservation->assignedRoomUnitIds() as $id) {
                $ids[] = $id;
            }
            if ($reservation->room_unit_id) {
                $ids[] = (int) $reservation->room_unit_id;
            }
        }

        return array_values(array_unique(array_filter($ids)));
    }

    private function unitHasArrivalToday(Hotel $hotel, HotelRoomUnit $unit): bool
    {
        $today = now()->toDateString();

        $direct = CmReservation::query()
            ->where('hotel_id', $hotel->id)
            ->where('status', '!=', CmReservation::STATUS_CANCELLED)
            ->whereDate('checkin', $today)
            ->where('room_unit_id', $unit->id)
            ->exists();

        if ($direct) {
            return true;
        }

        $arrivals = CmReservation::query()
            ->where('hotel_id', $hotel->id)
            ->where('status', '!=', CmReservation::STATUS_CANCELLED)
            ->whereDate('checkin', $today)
            ->get();

        foreach ($arrivals as $reservation) {
            if (in_array($unit->id, $reservation->assignedRoomUnitIds(), true)) {
                return true;
            }

            if ($reservation->room_unit_id || $reservation->isRoomAssigned()) {
                continue;
            }

            $typeName = strtolower((string) ($unit->roomType?->name ?? ''));
            $typeDisplay = strtolower((string) ($unit->roomType?->display_name ?? ''));
            if ($typeName === '' && $typeDisplay === '') {
                continue;
            }

            $label = strtolower($reservation->roomLabel());
            if ($label === '—') {
                continue;
            }

            if (($typeDisplay !== '' && str_contains($label, $typeDisplay))
                || ($typeName !== '' && str_contains($label, $typeName))) {
                return true;
            }
        }

        return false;
    }

    private function departmentAudience(string $department): string
    {
        $map = config('hotel_ops.department_audiences', []);

        return is_string($map[$department] ?? null) ? $map[$department] : ($department !== '' ? $department : 'front_desk');
    }
}