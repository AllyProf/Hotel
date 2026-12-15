<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\HotelDepartment;
use App\Models\HotelRole;
use App\Models\HotelSaasInvoice;
use App\Models\Plan;
use App\Models\User;
use App\Notifications\StaffInvitationNotification;
use App\Services\LoginTwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserManagementSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_view_permission_cannot_reach_write_routes(): void
    {
        [$hotel] = $this->makeHotel('staff-view');
        $role = $this->makeRole($hotel, 'Viewer', ['staff.view']);
        $viewer = $this->makeHotelStaff($hotel, $role);

        $this->actingAs($viewer)
            ->get(route('hotel.staff.index'))
            ->assertOk();

        $response = $this->get(route('hotel.staff.create'));
        $this->assertTrue(in_array($response->status(), [302, 403], true));

        $response = $this->post(route('hotel.staff.store'), []);
        $this->assertTrue(in_array($response->status(), [302, 403], true));
    }

    public function test_role_manager_cannot_grant_permissions_or_edit_system_roles(): void
    {
        [$hotel] = $this->makeHotel('role-manager');
        $managerRole = $this->makeRole($hotel, 'Role manager', ['roles.manage']);
        $manager = $this->makeHotelStaff($hotel, $managerRole);
        $systemRole = $this->makeRole($hotel, 'Protected role', ['dashboard.view'], true);

        $this->actingAs($manager)
            ->from(route('hotel.roles.create'))
            ->post(route('hotel.roles.store'), [
                'name' => 'Escalated role',
                'description' => '',
                'permissions' => ['settings.manage'],
            ])
            ->assertSessionHasErrors('permissions');

        $this->assertDatabaseMissing('hotel_roles', [
            'hotel_id' => $hotel->id,
            'name' => 'Escalated role',
        ]);

        $this->post(route('hotel.roles.store'), [
            'name' => 'Limited role',
            'description' => '',
            'permissions' => ['roles.manage'],
        ])->assertRedirect(route('hotel.roles.index'));
        $this->assertDatabaseHas('hotel_audit_events', [
            'hotel_id' => $hotel->id,
            'event' => 'role.created',
        ]);

        $response = $this->get(route('hotel.roles.edit', $systemRole));
        $this->assertTrue(in_array($response->status(), [302, 403], true));
    }

    public function test_department_manager_is_scoped_to_assigned_departments(): void
    {
        Notification::fake();
        Storage::fake('public');
        [$hotel, $admin] = $this->makeHotel('department-manager');
        $role = $this->makeRole($hotel, 'Department manager', ['staff.manage', 'roles.manage']);
        $manager = $this->makeHotelStaff($hotel, $role);
        $this->actingAs($admin)
            ->post(route('hotel.hr.departments.store'), [
                'name' => 'Manager Access Dept',
                'manager_user_id' => $manager->id,
            ])
            ->assertRedirect(route('hotel.hr.index', ['tab' => 'departments']));
        $managedDepartment = HotelDepartment::query()
            ->where('hotel_id', $hotel->id)
            ->where('manager_user_id', $manager->id)
            ->firstOrFail();
        $otherDepartment = HotelDepartment::query()->create([
            'hotel_id' => $hotel->id,
            'name' => 'Other Access Dept',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('hotel_audit_events', [
            'hotel_id' => $hotel->id,
            'event' => 'department.created',
        ]);
        $visible = $this->makeHotelStaff($hotel, $role, $managedDepartment, 'visible@example.com');
        $hidden = $this->makeHotelStaff($hotel, $role, $otherDepartment, 'hidden@example.com');

        $this->actingAs($manager)
            ->get(route('hotel.staff.index'))
            ->assertOk()
            ->assertSee($visible->email)
            ->assertDontSee($hidden->email);

        $response = $this->get(route('hotel.staff.edit', $hidden));
        $this->assertTrue(in_array($response->status(), [302, 403], true));

        $sharedRole = $this->makeRole($hotel, 'Shared staff role', ['staff.manage']);
        $hidden->hotel_role_id = $sharedRole->id;
        $hidden->save();
        $response = $this->get(route('hotel.roles.edit', $sharedRole));
        $this->assertTrue(in_array($response->status(), [302, 403], true));

        $privilegedRole = $this->makeRole($hotel, 'Settings manager', ['settings.manage']);
        $response = $this->actingAs($manager)->post(route('hotel.staff.store'), [
            'first_name' => 'Attempt',
            'last_name' => 'Escalation',
            'email' => 'escalation@example.com',
            'hotel_role_id' => $privilegedRole->id,
            'hotel_department_id' => $managedDepartment->id,
            'account_status' => User::STATUS_ACTIVE,
            'send_invitation' => '1',
            'staff_documents' => [
                'national_id' => UploadedFile::fake()->image('national-id.jpg'),
            ],
        ]);
        $this->assertTrue(in_array($response->status(), [302, 403], true));
        $this->assertDatabaseMissing('users', ['email' => 'escalation@example.com']);
    }

    public function test_invitation_activates_staff_and_directory_export_is_available(): void
    {
        Notification::fake();
        Storage::fake('public');
        [$hotel, $admin] = $this->makeHotel('staff-invitation');
        $role = $this->makeRole($hotel, 'Front desk', ['staff.view']);

        $this->actingAs($admin)
            ->post(route('hotel.staff.store'), [
                'first_name' => 'Amina',
                'middle_name' => 'Rehema',
                'last_name' => 'Moshi',
                'employee_id' => 'EMP-001',
                'job_title' => 'Receptionist',
                'gender' => 'female',
                'email' => 'amina@example.com',
                'hotel_role_id' => $role->id,
                'account_status' => User::STATUS_ACTIVE,
                'send_invitation' => '1',
                'staff_documents' => [
                    'national_id' => UploadedFile::fake()->image('national-id.jpg'),
                ],
            ])
            ->assertRedirect(route('hotel.invitations.index'));

        $pending = User::query()->where('email', 'amina@example.com')->firstOrFail();
        $this->assertSame(User::STATUS_PENDING_ACTIVATION, $pending->account_status);
        $this->assertFalse($pending->is_active);
        $this->assertSame('EMP-001', $pending->employee_id);
        $this->assertSame('Amina Rehema Moshi', $pending->displayName());
        $this->assertNotNull($pending->invited_at);
        Notification::assertSentTo($pending, StaffInvitationNotification::class);

        $csv = $this->get(route('hotel.staff.export', ['format' => 'csv']));
        $csv->assertDownload('staff-directory.csv');
        $this->assertStringContainsString('EMP-001', $csv->streamedContent());

        $xlsx = $this->get(route('hotel.staff.export', ['format' => 'xlsx']));
        $xlsx->assertDownload('staff-directory.xlsx');
        $this->assertNotEmpty($xlsx->streamedContent());

        $this->put(route('hotel.staff.update', $pending), [
            'first_name' => 'Amina',
            'middle_name' => 'Rehema',
            'last_name' => 'Moshi',
            'employee_id' => 'EMP-001',
            'job_title' => 'Front Desk Supervisor',
            'gender' => 'female',
            'email' => $pending->email,
            'hotel_role_id' => $role->id,
            'account_status' => User::STATUS_PENDING_ACTIVATION,
        ])->assertRedirect(route('hotel.staff.index'));
        $this->assertDatabaseHas('hotel_audit_events', [
            'hotel_id' => $hotel->id,
            'event' => 'staff.updated',
        ]);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $token = Password::broker()->createToken($pending);
        $newPassword = 'T9!'.Str::random(32).'aZ';
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $pending->email,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertRedirect(route('login'));

        $pending->refresh();
        $this->assertSame(User::STATUS_ACTIVE, $pending->account_status);
        $this->assertTrue($pending->is_active);
        $this->assertNotNull($pending->email_verified_at);
        $this->assertDatabaseHas('hotel_audit_events', [
            'hotel_id' => $hotel->id,
            'event' => 'staff.created',
        ]);
        $this->assertDatabaseHas('hotel_audit_events', [
            'hotel_id' => $hotel->id,
            'event' => 'staff.account_activated',
        ]);
    }

    public function test_five_failed_logins_lock_account_for_fifteen_minutes(): void
    {
        $user = new User;
        $user->fill([
            'name' => 'Locked user',
            'email' => 'locked@example.com',
            'password' => 'CorrectPassword123!',
        ]);
        $user->role = User::ROLE_HOTEL_STAFF;
        $user->is_active = true;
        $user->account_status = User::STATUS_ACTIVE;
        $user->save();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login'), [
                'email' => $user->email,
                'password' => 'incorrect',
            ]);
        }

        $user->refresh();
        $this->assertSame(User::STATUS_LOCKED, $user->account_status);
        $this->assertFalse($user->is_active);
        $this->assertSame(5, (int) $user->failed_login_attempts);
        $this->assertEqualsWithDelta(900, now()->diffInSeconds($user->locked_until), 1);

        $this->travel(16)->minutes();
        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'CorrectPassword123!',
        ])->assertRedirect(route('welcome'));

        $user->refresh();
        $this->assertSame(User::STATUS_ACTIVE, $user->account_status);
        $this->assertTrue($user->is_active);
        $this->assertSame(0, (int) $user->failed_login_attempts);
        $this->assertNotNull($user->last_login_at);
    }

    public function test_non_active_account_is_logged_out_on_authenticated_requests(): void
    {
        $user = new User;
        $user->fill([
            'name' => 'Suspended user',
            'email' => 'suspended@example.com',
            'password' => Hash::make('SomePassword123!'),
        ]);
        $user->role = User::ROLE_HOTEL_STAFF;
        $user->is_active = false;
        $user->account_status = User::STATUS_SUSPENDED;
        $user->save();

        $this->actingAs($user)
            ->get(route('welcome'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_platform_owner_is_not_blocked_by_hotel_account_lifecycle(): void
    {
        $owner = new User([
            'name' => 'Platform owner',
            'email' => 'platform-owner@example.com',
            'password' => 'OwnerPassword123!',
        ]);
        $owner->role = User::ROLE_PLATFORM_OWNER;
        $owner->is_active = false;
        $owner->account_status = User::STATUS_INACTIVE;
        $owner->save();

        $this->mock(LoginTwoFactorService::class, function ($mock) {
            $mock->shouldReceive('requiresChallenge')->once()->andReturn(false);
        });

        $this->post(route('login'), [
            'email' => $owner->email,
            'password' => 'OwnerPassword123!',
        ])->assertRedirect(route('welcome'));

        $this->assertAuthenticatedAs($owner);
        $this->get(route('dashboard'))->assertOk();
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
    private function makeRole(Hotel $hotel, string $name, array $permissions, bool $isSystem = false): HotelRole
    {
        return $hotel->roles()->create([
            'name' => $name,
            'description' => null,
            'permissions' => $permissions,
            'is_system' => $isSystem,
        ]);
    }

    private function makeHotelStaff(
        Hotel $hotel,
        HotelRole $role,
        ?HotelDepartment $department = null,
        string $email = 'staff@example.com',
    ): User {
        $staff = $hotel->users()->make([
            'name' => 'Staff member',
            'email' => $email,
            'password' => 'StaffPassword123!',
            'hotel_role_id' => $role->id,
            'hotel_department_id' => $department?->id,
        ]);
        $staff->role = User::ROLE_HOTEL_STAFF;
        $staff->is_active = true;
        $staff->account_status = User::STATUS_ACTIVE;
        $staff->save();

        return $staff;
    }
}
