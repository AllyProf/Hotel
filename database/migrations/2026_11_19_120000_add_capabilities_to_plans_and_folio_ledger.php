<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            if (! Schema::hasColumn('plans', 'capabilities')) {
                $table->json('capabilities')->nullable()->after('features');
            }
        });

        Schema::create('hotel_business_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->date('business_date');
            $table->string('status', 20)->default('open'); // open|closed
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('rooms_occupied')->default(0);
            $table->unsignedInteger('arrivals')->default(0);
            $table->unsignedInteger('departures')->default(0);
            $table->decimal('room_revenue', 14, 2)->default(0);
            $table->decimal('folio_charges', 14, 2)->default(0);
            $table->decimal('payments_collected', 14, 2)->default(0);
            $table->json('exceptions')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['hotel_id', 'business_date']);
            $table->index(['hotel_id', 'status']);
        });

        Schema::create('hotel_folio_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cm_reservation_id')->constrained('cm_reservations')->cascadeOnDelete();
            $table->date('business_date')->nullable();
            $table->string('type', 32); // room|service|payment|adjustment|tax|deposit
            $table->string('subtype', 64)->nullable(); // laundry|bar|manual|checkout_payment...
            $table->string('description')->nullable();
            $table->decimal('amount', 14, 2); // +charge / -payment
            $table->string('currency', 8)->nullable();
            $table->nullableMorphs('source');
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['hotel_id', 'business_date']);
            $table->index(['cm_reservation_id', 'type']);
            $table->index(['hotel_id', 'voided_at']);
        });

        $this->backfillPlanCapabilities();
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_folio_transactions');
        Schema::dropIfExists('hotel_business_days');

        Schema::table('plans', function (Blueprint $table) {
            if (Schema::hasColumn('plans', 'capabilities')) {
                $table->dropColumn('capabilities');
            }
        });
    }

    private function backfillPlanCapabilities(): void
    {
        $packs = config('plan_capabilities.tier_packs', []);
        $catalog = array_keys(config('plan_capabilities.catalog', []));

        foreach (DB::table('plans')->select(['id', 'slug', 'capabilities'])->get() as $plan) {
            if (! empty($plan->capabilities)) {
                continue;
            }

            $slug = (string) $plan->slug;
            $pack = is_array($packs[$slug] ?? null) ? $packs[$slug] : [];

            if (in_array('*', $pack, true)) {
                $caps = $catalog;
            } elseif ($pack !== []) {
                $caps = $pack;
            } else {
                // Unknown custom plan: grant only core PMS if they have the module later via seeder/admin
                $caps = ['pms.core', 'be.core', 'hk.core'];
            }

            DB::table('plans')->where('id', $plan->id)->update([
                'capabilities' => json_encode(array_values($caps)),
            ]);
        }
    }
};
