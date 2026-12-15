<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\HotelSaasInvoice;
use App\Models\HotelSecurityAlert;
use App\Models\HotelSecurityCheckpoint;
use App\Models\HotelSecurityPersonnel;
use App\Models\Plan;
use App\Models\User;
use App\Services\HotelSecurityAlertService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HotelSecurityModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_module_core_flows(): void
    {
        [$hotel, $admin] = $this->makeHotelWithSecurity();

        $this->actingAs($admin)
            ->get(route('hotel.security.dashboard'))
            ->assertOk();

        $this->post(route('hotel.security.devices.store'), [
            'name' => 'Test cam',
            'device_type' => 'camera',
            'integration_mode' => 'simulated',
            'provider' => 'demo',
        ])->assertRedirect();

        $device = $hotel->securityDevices()->where('name', 'Test cam')->firstOrFail();
        $this->post(route('hotel.security.devices.simulate', $device), [
            'event_type' => 'camera.online',
            'message' => 'Online',
        ])->assertRedirect();

        $this->post(route('hotel.security.visitors.check-in'), [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'host_name' => 'Front desk',
            'purpose' => 'Interview',
        ])->assertRedirect();
        $this->assertDatabaseHas('hotel_security_visitors', [
            'hotel_id' => $hotel->id,
            'first_name' => 'Jane',
            'status' => 'inside',
        ]);

        $guard = $this->makeGuardStaff($hotel, $admin);
        $personnel = HotelSecurityPersonnel::query()->create([
            'hotel_id' => $hotel->id,
            'user_id' => $guard->id,
            'security_role' => HotelSecurityPersonnel::ROLE_GUARD,
            'status' => HotelSecurityPersonnel::STATUS_ACTIVE,
            'assigned_by' => $admin->id,
        ]);

        $this->actingAs($admin)->post(route('hotel.security.shifts.store'), [
            'personnel_id' => $personnel->id,
            'starts_at' => now()->subMinutes(30)->format('Y-m-d\TH:i'),
            'ends_at' => now()->addHours(8)->format('Y-m-d\TH:i'),
        ])->assertRedirect();

        $shift = $hotel->securityShifts()->latest('id')->firstOrFail();
        $this->actingAs($guard)->post(route('hotel.security.shifts.check-in', $shift))->assertRedirect();

        $checkpoint = HotelSecurityCheckpoint::query()->create([
            'hotel_id' => $hotel->id,
            'name' => 'Gate A',
            'location' => 'Parking',
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->post(route('hotel.security.patrols.store'), [
            'name' => 'Evening round',
            'assigned_personnel_id' => $personnel->id,
            'starts_at' => now()->subMinutes(5)->format('Y-m-d\TH:i'),
            'ends_at' => now()->addHour()->format('Y-m-d\TH:i'),
            'checkpoint_ids' => [$checkpoint->id],
        ])->assertRedirect();

        $this->actingAs($guard)->post(route('hotel.security.patrols.scan'), [
            'checkpoint_public_id' => $checkpoint->public_id,
        ])->assertRedirect();
        $this->assertDatabaseHas('hotel_security_checkpoint_visits', [
            'hotel_id' => $hotel->id,
            'checkpoint_id' => $checkpoint->id,
        ]);

        $this->actingAs($admin)->post(route('hotel.security.incidents.store'), [
            'incident_type' => 'disturbance',
            'severity' => 'medium',
            'title' => 'Noise complaint',
            'description' => 'Guest reported loud music.',
            'location' => 'Room 204',
            'occurred_at' => now()->format('Y-m-d\TH:i'),
        ])->assertRedirect();
        $this->assertDatabaseHas('hotel_security_incidents', [
            'hotel_id' => $hotel->id,
            'title' => 'Noise complaint',
        ]);

        $alert = app(HotelSecurityAlertService::class)->create($hotel, [
            'alert_type' => 'test',
            'severity' => 'high',
            'title' => 'Test alert',
            'message' => 'Test message',
        ]);

        $this->actingAs($admin)->post(route('hotel.security.alerts.acknowledge', $alert))->assertRedirect();
        $this->assertDatabaseHas('hotel_security_alerts', [
            'id' => $alert->id,
            'status' => HotelSecurityAlert::STATUS_ACKNOWLEDGED,
        ]);
    }

    /** @return array{0: Hotel, 1: User} */
    private function makeHotelWithSecurity(): array
    {
        $plan = Plan::query()->create([
            'name' => 'Security plan',
            'slug' => 'plan-security',
            'price' => 1000,
            'billing_cycle' => 'monthly',
            'max_rooms' => 10,
            'max_users' => 25,
            'max_branches' => 5,
            'features' => ['property_management_system', 'physical_security_management'],
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $hotel = Hotel::query()->create([
            'name' => 'Security Hotel',
            'slug' => 'security-hotel',
            'email' => 'security@example.com',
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
            'name' => 'Security Admin',
            'email' => 'security-admin@example.com',
            'password' => 'AdminPassword123!',
        ]);
        $admin->role = User::ROLE_HOTEL_ADMIN;
        $admin->hotel_id = $hotel->id;
        $admin->is_active = true;
        $admin->account_status = User::STATUS_ACTIVE;
        $admin->save();

        return [$hotel, $admin];
    }

    private function makeGuardStaff(Hotel $hotel, User $admin): User
    {
        $role = $hotel->roles()->create([
            'name' => 'Guard',
            'permissions' => ['security.patrol', 'security.shifts.view'],
            'is_system' => false,
        ]);

        $guard = $hotel->users()->make([
            'name' => 'Guard One',
            'email' => 'guard-one@example.com',
            'password' => 'StaffPassword123!',
            'hotel_role_id' => $role->id,
        ]);
        $guard->role = User::ROLE_HOTEL_STAFF;
        $guard->is_active = true;
        $guard->account_status = User::STATUS_ACTIVE;
        $guard->save();

        return $guard;
    }
}