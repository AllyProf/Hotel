<?php

namespace Tests\Feature;

use App\Http\Controllers\Concerns\AuthorizesHotelOwned;
use App\Models\Hotel;
use App\Models\HotelAuditEvent;
use App\Models\HotelPosOrder;
use App\Models\HotelSaasInvoice;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_fill_ignores_privileged_role_and_hotel_id(): void
    {
        $user = new User;
        $user->fill([
            'name' => 'Staff',
            'email' => 'staff@example.com',
            'password' => 'password',
            'role' => User::ROLE_PLATFORM_OWNER,
            'hotel_id' => 999,
            'is_active' => false,
        ]);

        $this->assertNull($user->role);
        $this->assertNull($user->hotel_id);
        $this->assertNull($user->is_active);
        $this->assertSame('Staff', $user->name);
    }

    public function test_pos_requires_point_of_sale_plan_feature_not_accounting(): void
    {
        [$hotel, $admin] = $this->makeHotelWithFeatures([
            'property_management_system',
            'accounting_expenses_system',
        ]);

        $response = $this->actingAs($admin)->get(route('hotel.pos.index'));
        // App may redirect HTML 403s; never allow POS when feature is missing.
        $this->assertTrue(
            in_array($response->status(), [403, 302], true),
            'Expected forbidden or redirect away from POS'
        );
        if ($response->status() === 302) {
            $this->assertNotSame(route('hotel.pos.index'), $response->headers->get('Location'));
        }
    }

    public function test_pos_allowed_when_point_of_sale_feature_enabled(): void
    {
        [$hotel, $admin] = $this->makeHotelWithFeatures([
            'property_management_system',
            'point_of_sale_system',
        ]);

        // May redirect to HR when no POS dept — should not be 403 from plan gate.
        $response = $this->actingAs($admin)->get(route('hotel.pos.index'));
        $this->assertNotSame(403, $response->status());
        $this->assertTrue(in_array($response->status(), [200, 302], true));
    }

    public function test_sales_create_blocked_when_subscription_overdue(): void
    {
        [$hotel, $admin] = $this->makeHotelWithFeatures(['property_management_system']);

        HotelSaasInvoice::query()->create([
            'hotel_id' => $hotel->id,
            'plan_id' => $hotel->plan_id,
            'invoice_number' => 'TEST-OVERDUE-1',
            'invoice_date' => now()->subDays(40)->toDateString(),
            'period_start' => now()->subMonths(2)->toDateString(),
            'period_end' => now()->subMonth()->toDateString(),
            'amount' => 1000,
            'currency' => 'TZS',
            'status' => HotelSaasInvoice::STATUS_OVERDUE,
        ]);

        $this->actingAs($admin)
            ->get(route('sales.create'))
            ->assertRedirect(route('hotel.invoices.index'));
    }

    public function test_assert_owns_blocks_cross_hotel_models(): void
    {
        [, $adminA] = $this->makeHotelWithFeatures(['point_of_sale_system', 'property_management_system'], 'hotel-a');
        [$hotelB] = $this->makeHotelWithFeatures(['point_of_sale_system', 'property_management_system'], 'hotel-b');

        Schema::disableForeignKeyConstraints();
        $order = HotelPosOrder::query()->create([
            'hotel_id' => $hotelB->id,
            'hotel_pms_service_id' => 1,
            'status' => HotelPosOrder::STATUS_OPEN,
            'order_no' => 'POS-B-1',
            'subtotal' => 10,
            'tax_total' => 0,
            'discount' => 0,
            'total' => 10,
            'amount_paid' => 0,
            'balance' => 10,
            'ordered_at' => now(),
        ]);
        Schema::enableForeignKeyConstraints();

        $this->actingAs($adminA);

        $probe = new class
        {
            use AuthorizesHotelOwned;

            public function check(HotelPosOrder $order): void
            {
                $this->assertOwns($order);
            }
        };

        try {
            $probe->check($order);
            $this->fail('Expected cross-hotel assertOwns to abort');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
    }

    public function test_prune_audit_archives_before_delete(): void
    {
        Storage::fake('local');
        [$hotel] = $this->makeHotelWithFeatures(['property_management_system'], 'audit-hotel');

        HotelAuditEvent::query()->create([
            'hotel_id' => $hotel->id,
            'event' => 'test.old',
            'category' => HotelAuditEvent::CATEGORY_SYSTEM,
            'summary' => 'Old event',
            'subject_type' => 'test',
            'subject_id' => 1,
            'occurred_at' => now()->subDays(400),
            'properties' => ['ok' => true],
        ]);

        Artisan::call('hotel:prune-audit-events', ['--days' => 30]);

        $this->assertDatabaseMissing('hotel_audit_events', ['event' => 'test.old']);
        $files = Storage::disk('local')->allFiles('audit-archive/hotel');
        $this->assertNotEmpty($files);
    }

    /**
     * @param  list<string>  $features
     * @return array{0: Hotel, 1: User}
     */
    private function makeHotelWithFeatures(array $features, string $slug = 'demo-hotel'): array
    {
        $plan = Plan::query()->create([
            'name' => 'Test '.$slug,
            'slug' => 'plan-'.$slug,
            'price' => 1000,
            'billing_cycle' => 'monthly',
            'max_rooms' => 10,
            'max_users' => 10,
            'max_branches' => 1,
            'features' => $features,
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

        $admin = new User([
            'name' => 'Admin '.$slug,
            'email' => 'admin-'.$slug.'@example.com',
            'password' => 'password',
        ]);
        $admin->role = User::ROLE_HOTEL_ADMIN;
        $admin->hotel_id = $hotel->id;
        $admin->is_active = true;
        $admin->account_status = User::STATUS_ACTIVE;
        $admin->save();

        return [$hotel, $admin];
    }
}
