<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\HotelDepartment;
use App\Models\HotelSaasInvoice;
use App\Models\Plan;
use App\Models\User;
use App\Services\Departments\DepartmentOrgService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentOrgHubTest extends TestCase
{
    use RefreshDatabase;

    public function test_departments_are_not_auto_seeded(): void
    {
        [$hotel, $admin] = $this->makeHotel();

        app(DepartmentOrgService::class)->ensureCatalog($hotel);
        app(DepartmentOrgService::class)->listDepartments($hotel);

        $this->assertSame(0, HotelDepartment::query()->where('hotel_id', $hotel->id)->count());

        $this->actingAs($admin)
            ->get(route('hotel.departments.index'))
            ->assertOk()
            ->assertSee('No departments yet')
            ->assertDontSee('Front desk');
    }

    public function test_hotel_can_create_custom_department_and_optional_templates(): void
    {
        [$hotel, $admin] = $this->makeHotel();

        $this->actingAs($admin)
            ->post(route('hotel.departments.store'), [
                'name' => 'Spa & wellness',
                'code' => 'SPA',
                'department_type' => '',
            ])
            ->assertRedirect(route('hotel.departments.index'));

        $this->assertDatabaseHas('hotel_departments', [
            'hotel_id' => $hotel->id,
            'name' => 'Spa & wellness',
            'code' => 'SPA',
            'department_type' => null,
        ]);

        $this->actingAs($admin)
            ->post(route('hotel.departments.seed-templates'))
            ->assertRedirect(route('hotel.departments.index'));

        $this->assertGreaterThanOrEqual(12, HotelDepartment::query()->where('hotel_id', $hotel->id)->count());

        $fo = HotelDepartment::query()
            ->where('hotel_id', $hotel->id)
            ->where('code', 'FO')
            ->firstOrFail();

        $staff = new User([
            'name' => 'Desk Agent',
            'email' => 'desk-agent@example.com',
            'password' => 'Password123!',
        ]);
        $staff->role = User::ROLE_HOTEL_STAFF;
        $staff->hotel_id = $hotel->id;
        $staff->is_active = true;
        $staff->account_status = User::STATUS_ACTIVE;
        $staff->save();

        $service = app(DepartmentOrgService::class);
        $service->assignManager($hotel, $fo, $staff->id);
        $service->assignStaff($hotel, $fo, [$staff->id]);

        $this->actingAs($admin)
            ->get(route('hotel.departments.show', $fo))
            ->assertOk()
            ->assertSee('Module shortcuts')
            ->assertSee('Desk Agent');

        $this->actingAs($admin)
            ->put(route('hotel.departments.update', $fo), [
                'name' => 'Front office team',
                'code' => 'FO',
                'department_type' => 'front_office',
                'is_active' => '1',
            ])
            ->assertRedirect(route('hotel.departments.show', $fo));

        $this->assertDatabaseHas('hotel_departments', [
            'id' => $fo->id,
            'name' => 'Front office team',
        ]);

        $this->actingAs($admin)
            ->delete(route('hotel.departments.destroy', $fo))
            ->assertRedirect(route('hotel.departments.index'));

        $this->assertDatabaseMissing('hotel_departments', ['id' => $fo->id]);
        $this->assertDatabaseHas('users', [
            'id' => $staff->id,
            'hotel_department_id' => null,
        ]);
    }

    /** @return array{0: Hotel, 1: User} */
    private function makeHotel(): array
    {
        $plan = Plan::query()->create([
            'name' => 'Dept Org Plan',
            'slug' => 'plan-dept-org',
            'price' => 1000,
            'billing_cycle' => 'monthly',
            'max_rooms' => 20,
            'max_users' => 40,
            'max_branches' => 5,
            'features' => [
                'property_management_system',
                'hr_employee_management_system',
            ],
            'is_active' => true,
            'sort_order' => 10,
        ]);

        $hotel = Hotel::query()->create([
            'name' => 'Dept Org Hotel',
            'slug' => 'dept-org-hotel',
            'email' => 'dept-org@example.com',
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
            'name' => 'Dept Admin',
            'email' => 'dept-admin@example.com',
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
