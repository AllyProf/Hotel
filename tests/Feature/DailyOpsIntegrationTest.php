<?php

namespace Tests\Feature;

use App\Models\CmReservation;
use App\Models\Hotel;
use App\Models\HotelAsset;
use App\Models\HotelGuestServiceRequest;
use App\Models\HotelHousekeepingTask;
use App\Models\HotelLeaveRequest;
use App\Models\HotelOpsApproval;
use App\Models\HotelPmSchedule;
use App\Models\HotelPosOrder;
use App\Models\HotelPmsService;
use App\Models\HotelRoom;
use App\Models\HotelRoomUnit;
use App\Models\HotelSaasInvoice;
use App\Models\Plan;
use App\Models\User;
use App\Models\HotelSecurityIncident;
use App\Services\CheckInService;
use App\Services\CheckOutService;
use App\Services\Erp\HousekeepingMaintenanceService;
use App\Services\Erp\MaintenanceAssetService;
use App\Services\HotelSecurityIncidentService;
use App\Services\Hr\LeaveRequestService;
use App\Services\Ops\OpsIntegrationService;
use App\Services\Pms\GuestServiceRequestService;
use App\Services\Pos\KitchenDisplayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyOpsIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_marks_dirty_and_creates_hk_task(): void
    {
        [$hotel, $admin] = $this->makeHotelWithPmsAndHk();
        $unit = $this->makeRoomUnit($hotel, '201');
        $unit->update(['status' => HotelRoomUnit::STATUS_AVAILABLE]);

        $reservation = CmReservation::query()->create([
            'hotel_id' => $hotel->id,
            'hotel_code' => $hotel->slug,
            'booking_id' => 'BK-CO-1',
            'channel' => 'Walk-in',
            'action' => 'book',
            'status' => CmReservation::STATUS_CONFIRMED,
            'pms_status' => CmReservation::PMS_CHECKED_IN,
            'room_unit_id' => $unit->id,
            'checked_in_at' => now(),
            'checkin' => now()->subDay(),
            'checkout' => now(),
            'guest_first_name' => 'Alex',
            'guest_last_name' => 'Guest',
            'amount_after_tax' => 100,
            'amount_paid' => 100,
            'currency' => 'USD',
        ]);

        $this->assertDatabaseMissing('hotel_housekeeping_tasks', [
            'hotel_id' => $hotel->id,
            'hotel_room_unit_id' => $unit->id,
        ]);

        app(CheckOutService::class)->checkOut($hotel, $reservation);
        $unit->refresh();

        $this->assertSame(HotelRoomUnit::STATUS_DIRTY, $unit->status);
        $this->assertDatabaseHas('hotel_housekeeping_tasks', [
            'hotel_id' => $hotel->id,
            'hotel_room_unit_id' => $unit->id,
            'task_type' => 'checkout_clean',
            'status' => HotelHousekeepingTask::STATUS_PENDING,
        ]);
    }

    public function test_inspection_pass_creates_front_office_notification(): void
    {
        [$hotel, $admin] = $this->makeHotelWithPmsAndHk();
        $unit = $this->makeRoomUnit($hotel, '102');
        $task = HotelHousekeepingTask::query()->create([
            'hotel_id' => $hotel->id,
            'hotel_room_unit_id' => $unit->id,
            'room_no' => '102',
            'task_type' => 'checkout_clean',
            'status' => HotelHousekeepingTask::STATUS_COMPLETED,
            'inspection_status' => HotelHousekeepingTask::INSPECTION_PENDING,
            'priority' => 'normal',
            'due_at' => now(),
            'created_by' => $admin->id,
        ]);
        $unit->update(['status' => HotelRoomUnit::STATUS_CLEANED]);

        $checklist = [];
        foreach (array_keys(config('hotel_erp_hk.inspection.checklist', [])) as $key) {
            $checklist[$key] = '1';
        }

        app(HousekeepingMaintenanceService::class)->submitInspection($hotel, $task, true, $checklist, 'OK');

        $this->assertDatabaseHas('hotel_ops_notifications', [
            'hotel_id' => $hotel->id,
            'type' => 'room_ready',
            'user_id' => $admin->id,
        ]);
    }

    public function test_guest_room_service_creates_ops_task_with_f_and_b_department(): void
    {
        [$hotel, $admin] = $this->makeHotelWithPmsAndHk();
        $this->actingAs($admin);

        $request = app(GuestServiceRequestService::class)->create($hotel, [
            'request_type' => 'room_service',
            'priority' => 'normal',
            'title' => 'Club sandwich',
            'description' => 'No onions',
        ]);

        $request->refresh();
        $this->assertSame('f_and_b', $request->department);
        $this->assertDatabaseHas('hotel_ops_tasks', [
            'hotel_id' => $hotel->id,
            'department' => 'f_and_b',
            'source_type' => HotelGuestServiceRequest::class,
            'source_id' => $request->id,
        ]);
    }

    public function test_kitchen_ready_creates_notification(): void
    {
        [$hotel, $admin] = $this->makeHotelWithPmsAndHk();

        $service = HotelPmsService::query()->create([
            'hotel_id' => $hotel->id,
            'name' => 'Restaurant POS',
            'category' => 'restaurant',
            'show_in_pos' => true,
            'is_active' => true,
            'amount' => 0,
            'currency' => 'USD',
        ]);

        $order = HotelPosOrder::query()->create([
            'hotel_id' => $hotel->id,
            'hotel_pms_service_id' => $service->id,
            'status' => HotelPosOrder::STATUS_OPEN,
            'kitchen_status' => 'preparing',
            'order_no' => 'POS-INT-1',
            'subtotal' => 10,
            'tax_total' => 0,
            'total' => 10,
            'currency' => 'USD',
            'balance' => 10,
            'ordered_at' => now(),
        ]);

        app(KitchenDisplayService::class)->updateKitchenStatus($hotel, $order, 'ready', $admin);

        $this->assertDatabaseHas('hotel_ops_notifications', [
            'hotel_id' => $hotel->id,
            'type' => 'kitchen_ready',
            'audience' => 'f_and_b',
        ]);
    }

    public function test_pm_overdue_sync_creates_work_order_via_integration(): void
    {
        [$hotel, $admin] = $this->makeHotelWithPmsAndHk();
        $asset = app(MaintenanceAssetService::class)->createAsset($hotel, [
            'asset_number' => 'AST-INT',
            'name' => 'Lift motor',
        ]);
        HotelPmSchedule::query()->create([
            'hotel_id' => $hotel->id,
            'hotel_asset_id' => $asset->id,
            'title' => 'Quarterly service',
            'frequency' => 'quarterly',
            'next_due_on' => now()->subDay()->toDateString(),
            'status' => HotelPmSchedule::STATUS_ACTIVE,
        ]);

        $created = app(OpsIntegrationService::class)->syncOverduePmToWorkOrders($hotel);

        $this->assertSame(1, $created);
        $this->assertDatabaseHas('hotel_maintenance_orders', [
            'hotel_id' => $hotel->id,
            'title' => 'PM: Quarterly service',
        ]);
    }

    public function test_cleaned_room_cannot_be_assigned_until_inspection_passes(): void
    {
        [$hotel, $admin] = $this->makeHotelWithPmsAndHk();
        $unit = $this->makeRoomUnit($hotel, '301');
        $unit->update(['status' => HotelRoomUnit::STATUS_CLEANED]);

        $reservation = CmReservation::query()->create([
            'hotel_id' => $hotel->id,
            'hotel_code' => $hotel->slug,
            'booking_id' => 'BK-CLEAN-1',
            'channel' => 'Walk-in',
            'action' => 'book',
            'status' => CmReservation::STATUS_CONFIRMED,
            'pms_status' => CmReservation::PMS_RESERVED,
            'checkin' => now(),
            'checkout' => now()->addDay(),
            'guest_first_name' => 'Pat',
            'guest_last_name' => 'Arrive',
            'amount_after_tax' => 80,
            'currency' => 'USD',
            'payload' => [
                'rooms' => [[
                    'room_type_id' => $unit->hotel_room_id,
                    'occupancy' => ['adults' => 1],
                ]],
            ],
        ]);

        $available = app(CheckInService::class)->isUnitAvailable($unit, $reservation, $reservation->id);
        $this->assertFalse($available);

        $unit->update(['status' => HotelRoomUnit::STATUS_AVAILABLE]);
        $this->assertTrue(app(CheckInService::class)->isUnitAvailable($unit->fresh(), $reservation, $reservation->id));
    }

    public function test_security_incident_creates_ops_notification_and_task(): void
    {
        [$hotel, $admin] = $this->makeHotelWithPmsAndHk();
        $this->actingAs($admin);

        $incident = app(HotelSecurityIncidentService::class)->report($hotel, $admin, [
            'title' => 'Lobby disturbance',
            'description' => 'Guests arguing at reception.',
            'incident_type' => 'disturbance',
            'severity' => 'high',
            'location' => 'Lobby',
            'occurred_at' => now(),
        ]);

        $this->assertInstanceOf(HotelSecurityIncident::class, $incident);
        $this->assertDatabaseHas('hotel_ops_notifications', [
            'hotel_id' => $hotel->id,
            'type' => 'security_incident',
        ]);
        $this->assertDatabaseHas('hotel_ops_tasks', [
            'hotel_id' => $hotel->id,
            'department' => 'security',
            'source_id' => $incident->id,
        ]);
    }

    public function test_leave_direct_approve_closes_ops_approval(): void
    {
        [$hotel, $admin] = $this->makeHotelWithPmsAndHk();

        $leave = app(LeaveRequestService::class)->apply($hotel, $admin, [
            'leave_type' => 'annual',
            'starts_on' => now()->addDays(3)->toDateString(),
            'ends_on' => now()->addDays(5)->toDateString(),
            'reason' => 'Travel',
        ]);

        $approval = HotelOpsApproval::query()
            ->where('hotel_id', $hotel->id)
            ->where('subject_type', HotelLeaveRequest::class)
            ->where('subject_id', $leave->id)
            ->first();
        $this->assertNotNull($approval);
        $this->assertSame(HotelOpsApproval::STATUS_PENDING, $approval->status);

        app(LeaveRequestService::class)->approveDirect($hotel, $leave, $admin, 'OK');

        $approval->refresh();
        $this->assertSame(HotelOpsApproval::STATUS_APPROVED, $approval->status);
    }

    /** @return array{0: Hotel, 1: User} */
    private function makeHotelWithPmsAndHk(): array
    {
        $plan = Plan::query()->create([
            'name' => 'Daily Ops Integration',
            'slug' => 'plan-daily-ops-int',
            'price' => 1000,
            'billing_cycle' => 'monthly',
            'max_rooms' => 20,
            'max_users' => 40,
            'max_branches' => 5,
            'features' => [
                'property_management_system',
                'housekeeping_maintenance_system',
                'point_of_sale_system',
                'hr_employee_management_system',
                'physical_security_management',
            ],
            'is_active' => true,
            'sort_order' => 10,
        ]);

        $hotel = Hotel::query()->create([
            'name' => 'Integration Hotel',
            'slug' => 'integration-hotel',
            'email' => 'integration@example.com',
            'city' => 'Dar',
            'country' => 'Tanzania',
            'country_code' => 'TZ',
            'plan_id' => $plan->id,
            'status' => Hotel::STATUS_ACTIVE,
        ]);

        HotelSaasInvoice::query()
            ->where('hotel_id', $hotel->id)
            ->update([
                'status' => HotelSaasInvoice::STATUS_PAID,
                'paid_at' => now(),
            ]);

        $admin = new User([
            'name' => 'Integration Admin',
            'email' => 'integration-admin@example.com',
            'password' => 'AdminPassword123!',
        ]);
        $admin->role = User::ROLE_HOTEL_ADMIN;
        $admin->hotel_id = $hotel->id;
        $admin->is_active = true;
        $admin->account_status = User::STATUS_ACTIVE;
        $admin->save();

        return [$hotel, $admin];
    }

    private function makeRoomUnit(Hotel $hotel, string $roomNumber): HotelRoomUnit
    {
        $room = HotelRoom::query()->create([
            'hotel_id' => $hotel->id,
            'name' => 'standard',
            'display_name' => 'Standard',
            'is_enabled' => true,
            'room_count' => 1,
            'rank' => 1,
        ]);

        return HotelRoomUnit::query()->create([
            'hotel_id' => $hotel->id,
            'hotel_room_id' => $room->id,
            'room_number' => $roomNumber,
            'status' => HotelRoomUnit::STATUS_AVAILABLE,
        ]);
    }
}