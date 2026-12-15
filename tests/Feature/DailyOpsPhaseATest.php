<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\HotelHousekeepingTask;
use App\Models\HotelRoom;
use App\Models\HotelRoomUnit;
use App\Models\HotelSaasInvoice;
use App\Models\Plan;
use App\Models\User;
use App\Services\HotelDashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyOpsPhaseATest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_ops_phase_a_hk_inspection_guest_services_dashboard(): void
    {
        [$hotel, $admin] = $this->makeHotelWithPmsAndHk();

        $room = HotelRoom::query()->create([
            'hotel_id' => $hotel->id,
            'name' => 'standard',
            'display_name' => 'Standard',
            'is_enabled' => true,
            'room_count' => 1,
            'rank' => 1,
        ]);

        $unit = HotelRoomUnit::query()->create([
            'hotel_id' => $hotel->id,
            'hotel_room_id' => $room->id,
            'room_number' => '101',
            'status' => HotelRoomUnit::STATUS_DIRTY,
        ]);

        $task = HotelHousekeepingTask::query()->create([
            'hotel_id' => $hotel->id,
            'hotel_room_unit_id' => $unit->id,
            'room_no' => '101',
            'room_type_name' => 'Standard',
            'task_type' => 'checkout_clean',
            'status' => HotelHousekeepingTask::STATUS_PENDING,
            'priority' => 'normal',
            'due_at' => now(),
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->post(route('hotel.maintenance-hk.hk.complete', $task))
            ->assertRedirect();

        $task->refresh();
        $unit->refresh();

        $this->assertSame(HotelHousekeepingTask::STATUS_COMPLETED, $task->status);
        $this->assertSame(HotelHousekeepingTask::INSPECTION_PENDING, $task->inspection_status);
        $this->assertSame(HotelRoomUnit::STATUS_CLEANED, $unit->status);

        $checklist = [];
        foreach (array_keys(config('hotel_erp_hk.inspection.checklist', [])) as $key) {
            $checklist[$key] = '1';
        }

        $this->actingAs($admin)
            ->post(route('hotel.maintenance-hk.hk.inspect', $task), [
                'passed' => '1',
                'checklist' => $checklist,
                'notes' => 'OK',
            ])
            ->assertRedirect();

        $task->refresh();
        $unit->refresh();

        $this->assertSame(HotelHousekeepingTask::INSPECTION_PASSED, $task->inspection_status);
        $this->assertSame(HotelRoomUnit::STATUS_AVAILABLE, $unit->status);

        $this->actingAs($admin)
            ->post(route('hotel.guest-services.store'), [
                'request_type' => 'inquiry',
                'priority' => 'normal',
                'title' => 'Extra towels',
                'description' => 'Guest asked for more towels.',
                'hotel_room_unit_id' => $unit->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('hotel_guest_service_requests', [
            'hotel_id' => $hotel->id,
            'title' => 'Extra towels',
            'status' => 'open',
        ]);

        $this->actingAs($admin)
            ->get(route('hotel.guest-services.index'))
            ->assertOk();

        $snapshot = app(HotelDashboardService::class)->snapshot($hotel);
        $this->assertArrayHasKey('ops_briefing', $snapshot);
        $this->assertArrayHasKey('period', $snapshot['ops_briefing']);
        $this->assertArrayHasKey('open_guest_requests', $snapshot['ops_briefing']);

        $this->actingAs($admin)
            ->get(route('hotel.dashboard'))
            ->assertOk()
            ->assertSee('Guest requests', false);
    }

    /** @return array{0: Hotel, 1: User} */
    private function makeHotelWithPmsAndHk(): array
    {
        $plan = Plan::query()->create([
            'name' => 'Daily Ops plan',
            'slug' => 'plan-daily-ops',
            'price' => 1000,
            'billing_cycle' => 'monthly',
            'max_rooms' => 10,
            'max_users' => 25,
            'max_branches' => 5,
            'features' => ['property_management_system', 'housekeeping_maintenance_system'],
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $hotel = Hotel::query()->create([
            'name' => 'Daily Ops Hotel',
            'slug' => 'daily-ops-hotel',
            'email' => 'dailyops@example.com',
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
            'name' => 'Daily Ops Admin',
            'email' => 'dailyops-admin@example.com',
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