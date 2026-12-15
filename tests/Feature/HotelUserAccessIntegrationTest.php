<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\HotelSaasInvoice;
use App\Models\Plan;
use App\Models\User;
use App\Services\Auth\HotelAccessPolicyService;
use App\Services\HotelSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HotelUserAccessIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_hotel_admin_can_open_integrated_user_management_screens(): void
    {
        [, $admin] = $this->makeHotel('um-integration');
        $this->actingAs($admin);

        foreach ([
            'hotel.staff.index',
            'hotel.invitations.index',
            'hotel.invitations.settings',
            'hotel.access-security.index',
            'hotel.roles.index',
            'hotel.roles.matrix',
            'hotel.roles.assignments',
            'hotel.audit-logs.index',
            'hotel.departments.index',
        ] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_hr_settings_save_preserves_access_policy(): void
    {
        [$hotel, $admin] = $this->makeHotel('hr-preserve-access');
        $this->actingAs($admin);

        app(HotelAccessPolicyService::class)->updateAccess($hotel, [
            'lockout_max_attempts' => 9,
            'invitation_ttl_minutes' => 120,
            'two_factor_staff' => true,
        ]);

        $this->put(route('hotel.settings.update'), [
            'tab' => 'hr',
            'min_password_length' => 10,
            'require_strong_password' => 1,
            'email_domain_hints' => 'hotel.test',
            'staff_document_types' => [
                ['key' => 'national_id', 'label' => 'ID', 'enabled' => 1, 'required' => 1],
            ],
        ])->assertRedirect();

        $settings = app(HotelSettingsService::class)->ensureDefaults($hotel->fresh());
        $access = $settings->hr['access'] ?? [];

        $this->assertSame(9, (int) ($access['lockout_max_attempts'] ?? 0));
        $this->assertSame(120, (int) ($access['invitation_ttl_minutes'] ?? 0));
        $this->assertTrue((bool) ($access['two_factor_staff'] ?? false));
        $this->assertSame(10, (int) ($settings->hr['min_password_length'] ?? 0));
    }

    public function test_access_security_settings_round_trip(): void
    {
        [$hotel, $admin] = $this->makeHotel('access-roundtrip');
        $this->actingAs($admin);

        $this->post(route('hotel.access-security.settings.update'), [
            'lockout_max_attempts' => 7,
            'lockout_minutes' => 20,
            'two_factor_staff' => 1,
            'allowed_ips' => "127.0.0.1\n10.0.0.5",
            'access_days' => ['mon', 'tue', 'wed', 'thu', 'fri'],
            'access_start' => '08:00',
            'access_end' => '18:00',
            'timezone' => 'Africa/Dar_es_Salaam',
            'audit_retention_days' => 90,
        ])->assertRedirect(route('hotel.access-security.index'));

        $access = app(HotelAccessPolicyService::class)->settings($hotel->fresh());
        $this->assertSame(7, (int) $access['lockout_max_attempts']);
        $this->assertSame(20, (int) $access['lockout_minutes']);
        $this->assertTrue((bool) $access['two_factor_staff']);
        $this->assertSame(['127.0.0.1', '10.0.0.5'], $access['allowed_ips']);
        $this->assertSame('08:00', $access['access_start']);
        $this->assertSame(90, (int) $access['audit_retention_days']);
    }

    /** @return array{0: Hotel, 1: User} */
    private function makeHotel(string $slug): array
    {
        $plan = Plan::query()->create([
            'name' => 'Test '.$slug,
            'slug' => 'plan-'.$slug,
            'price' => 1000,
            'billing_cycle' => 'monthly',
            'max_rooms' => 10,
            'max_users' => 25,
            'max_branches' => 5,
            'features' => ['property_management_system', 'hr_employee_management_system'],
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $hotel = Hotel::query()->create([
            'name' => 'Hotel '.$slug,
            'slug' => $slug,
            'email' => $slug.'@example.com',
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
            'name' => 'Admin '.$slug,
            'email' => 'admin-'.$slug.'@example.com',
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
