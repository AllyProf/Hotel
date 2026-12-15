<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\HotelAsset;
use App\Models\HotelCrmLead;
use App\Models\HotelItTicket;
use App\Models\HotelLinenBatch;
use App\Models\HotelLeaveRequest;
use App\Models\HotelOpsApproval;
use App\Models\HotelOpsTask;
use App\Models\HotelPmSchedule;
use App\Models\HotelPosOrder;
use App\Models\HotelPmsService;
use App\Models\HotelSaasInvoice;
use App\Models\Plan;
use App\Models\User;
use App\Services\Crm\CrmLeadService;
use App\Services\Erp\MaintenanceAssetService;
use App\Services\Hr\LeaveRequestService;
use App\Services\It\ItTicketService;
use App\Services\Linen\LinenBatchService;
use App\Services\Ops\OpsApprovalService;
use App\Services\Ops\OpsTaskService;
use App\Services\Pos\KitchenDisplayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyOpsPhaseBCTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_ops_phase_b_c_core_flows(): void
    {
        [$hotel, $admin] = $this->makeHotelWithOpsFeatures();

        $task = app(OpsTaskService::class)->create($hotel, [
            'title' => 'Prep briefing boards',
            'department' => 'front_desk',
        ], $admin);
        $this->assertDatabaseHas('hotel_ops_tasks', [
            'hotel_id' => $hotel->id,
            'reference' => $task->reference,
        ]);
        $this->assertStringStartsWith('OPT-', $task->reference);

        $approval = app(OpsApprovalService::class)->request($hotel, [
            'approval_type' => HotelOpsApproval::TYPE_PURCHASE,
            'title' => 'Test purchase approval',
            'amount' => 150,
        ], $admin);
        app(OpsApprovalService::class)->approve($hotel, $approval, $admin);
        $this->assertDatabaseHas('hotel_ops_approvals', [
            'id' => $approval->id,
            'status' => HotelOpsApproval::STATUS_APPROVED,
        ]);

        $assetService = app(MaintenanceAssetService::class);
        $asset = $assetService->createAsset($hotel, [
            'asset_number' => 'AST-001',
            'name' => 'Boiler unit',
        ]);
        $schedule = $assetService->createPmSchedule($hotel, [
            'hotel_asset_id' => $asset->id,
            'title' => 'Monthly inspection',
            'frequency' => 'monthly',
            'next_due_on' => now()->toDateString(),
        ]);
        $assetService->completePm($hotel, $schedule);
        $schedule->refresh();
        $this->assertNotNull($schedule->last_completed_on);
        $this->assertTrue($schedule->next_due_on->gt(now()));

        app(LeaveRequestService::class)->apply($hotel, $admin, [
            'leave_type' => 'annual',
            'starts_on' => now()->addWeek()->toDateString(),
            'ends_on' => now()->addWeeks(2)->toDateString(),
            'reason' => 'Family',
        ]);
        $this->assertDatabaseHas('hotel_leave_requests', [
            'hotel_id' => $hotel->id,
            'user_id' => $admin->id,
            'status' => HotelLeaveRequest::STATUS_PENDING,
        ]);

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
            'kitchen_status' => 'pending',
            'order_no' => 'POS-TEST-1',
            'subtotal' => 10,
            'tax_total' => 0,
            'total' => 10,
            'currency' => 'USD',
            'balance' => 10,
            'ordered_at' => now(),
        ]);

        app(KitchenDisplayService::class)->updateKitchenStatus($hotel, $order, 'ready', $admin);
        $this->assertDatabaseHas('hotel_pos_orders', [
            'id' => $order->id,
            'kitchen_status' => 'ready',
        ]);

        $lead = app(CrmLeadService::class)->create($hotel, [
            'name' => 'Corporate prospect',
            'email' => 'corp@example.com',
        ], $admin);
        $this->assertInstanceOf(HotelCrmLead::class, $lead);

        $batch = app(LinenBatchService::class)->collect($hotel, [
            'source_location' => 'Floor 2',
            'items' => [['item_type' => 'towel', 'quantity' => 5]],
        ], $admin);
        $this->assertInstanceOf(HotelLinenBatch::class, $batch);

        $ticket = app(ItTicketService::class)->create($hotel, [
            'title' => 'POS terminal offline',
        ], $admin);
        $this->assertInstanceOf(HotelItTicket::class, $ticket);

        $this->actingAs($admin)->get(route('hotel.ops.tasks.index'))->assertOk();
        $this->actingAs($admin)->get(route('hotel.ops.approvals.index'))->assertOk();
        $this->actingAs($admin)->get(route('hotel.pos.kitchen'))->assertOk();
        $this->actingAs($admin)->get(route('hotel.crm.index'))->assertOk();
        $this->actingAs($admin)->get(route('hotel.linen.index'))->assertOk();
        $this->actingAs($admin)->get(route('hotel.it.tickets.index'))->assertOk();
    }

    /** @return array{0: Hotel, 1: User} */
    private function makeHotelWithOpsFeatures(): array
    {
        $plan = Plan::query()->create([
            'name' => 'Daily ops plan',
            'slug' => 'plan-daily-ops',
            'price' => 1200,
            'billing_cycle' => 'monthly',
            'max_rooms' => 20,
            'max_users' => 40,
            'max_branches' => 5,
            'features' => [
                'property_management_system',
                'point_of_sale_system',
                'housekeeping_maintenance_system',
                'hr_employee_management_system',
                'crm_leads_management_system',
                'accounting_expenses_system',
            ],
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $hotel = Hotel::query()->create([
            'name' => 'Daily Ops Hotel',
            'slug' => 'daily-ops-hotel',
            'email' => 'ops@example.com',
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
            'name' => 'Ops Admin',
            'email' => 'ops-admin@example.com',
            'password' => 'AdminPassword123!',
        ]);
        $admin->role = User::ROLE_HOTEL_ADMIN;
        $admin->hotel_id = $hotel->id;
        $admin->is_active = true;
        $admin->account_status = User::STATUS_ACTIVE;
        $admin->save();

        return [$hotel, $admin];
    }
}