<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\HotelRole;
use App\Models\HotelSaasInvoice;
use App\Models\Plan;
use App\Models\User;
use App\Services\Auth\SessionInvalidationService;
use App\Services\Staff\StaffInvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HotelUserAccessManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_invitation_revoke_blocks_usable_invite(): void
    {
        [$hotel, $admin] = $this->makeHotel('invite-revoke');
        $role = $this->makeRole($hotel, 'Staff', ['staff.manage']);
        $pending = $this->makePendingStaff($hotel, $role);

        $this->actingAs($admin);
        app(StaffInvitationService::class)->revoke($pending, $hotel);
        $pending->refresh();

        $this->assertFalse(app(StaffInvitationService::class)->isInviteUsable($pending));
        $this->assertNotNull($pending->invitation_revoked_at);
        $this->assertSame(StaffInvitationService::STATUS_REVOKED, $pending->invitation_delivery_status);
    }

    public function test_session_invalidation_deletes_sessions_row(): void
    {
        [$hotel, $admin] = $this->makeHotel('sessions');
        $role = $this->makeRole($hotel, 'Staff', ['staff.view']);
        $staff = $this->makeHotelStaff($hotel, $role, email: 'active@example.com');

        DB::table('sessions')->insert([
            'id' => 'test-session-1',
            'user_id' => $staff->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => base64_encode(''),
            'last_activity' => time(),
        ]);

        app(SessionInvalidationService::class)->invalidateUser($staff);

        $this->assertDatabaseMissing('sessions', ['user_id' => $staff->id]);
    }

    public function test_archived_staff_excluded_from_default_staff_list(): void
    {
        [$hotel, $admin] = $this->makeHotel('archived-list');
        $role = $this->makeRole($hotel, 'Manager', ['staff.manage', 'staff.view']);
        $this->actingAs($admin);

        $active = $this->makeHotelStaff($hotel, $role, email: 'visible@example.com');
        $archived = $this->makeHotelStaff($hotel, $role, email: 'hidden@example.com');
        $archived->forceFill([
            'account_status' => User::STATUS_ARCHIVED,
            'is_active' => false,
            'archived_at' => now(),
        ])->save();

        $response = $this->get(route('hotel.staff.index'));
        $response->assertOk();
        $response->assertSee($active->email, false);
        $response->assertDontSee($archived->email, false);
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

    /** @param  list<string>  $permissions */
    private function makeRole(Hotel $hotel, string $name, array $permissions): HotelRole
    {
        return $hotel->roles()->create([
            'name' => $name,
            'description' => null,
            'permissions' => $permissions,
            'is_system' => false,
        ]);
    }

    private function makeHotelStaff(Hotel $hotel, HotelRole $role, string $email = 'staff@example.com'): User
    {
        $staff = $hotel->users()->make([
            'name' => 'Staff member',
            'email' => $email,
            'password' => 'StaffPassword123!',
            'hotel_role_id' => $role->id,
        ]);
        $staff->role = User::ROLE_HOTEL_STAFF;
        $staff->is_active = true;
        $staff->account_status = User::STATUS_ACTIVE;
        $staff->save();

        return $staff;
    }

    private function makePendingStaff(Hotel $hotel, HotelRole $role): User
    {
        $staff = $hotel->users()->make([
            'name' => 'Pending Staff',
            'email' => 'pending@example.com',
            'password' => 'random-password',
            'hotel_role_id' => $role->id,
        ]);
        $staff->role = User::ROLE_HOTEL_STAFF;
        $staff->is_active = false;
        $staff->account_status = User::STATUS_PENDING_ACTIVATION;
        $staff->invitation_sent_at = now();
        $staff->invitation_expires_at = now()->addHour();
        $staff->invitation_delivery_status = StaffInvitationService::STATUS_SENT;
        $staff->save();

        return $staff;
    }
}