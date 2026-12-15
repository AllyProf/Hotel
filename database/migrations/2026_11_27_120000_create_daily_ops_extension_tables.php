<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hotel_housekeeping_tasks', function (Blueprint $table) {
            if (! Schema::hasColumn('hotel_housekeeping_tasks', 'inspection_status')) {
                $table->string('inspection_status', 32)->nullable()->after('status');
                $table->json('inspection_checklist')->nullable()->after('inspection_status');
                $table->text('inspection_notes')->nullable()->after('inspection_checklist');
                $table->foreignId('inspected_by')->nullable()->after('inspection_notes')->constrained('users')->nullOnDelete();
                $table->timestamp('inspected_at')->nullable()->after('inspected_by');
            }
        });

        Schema::table('hotel_room_units', function (Blueprint $table) {
            if (! Schema::hasColumn('hotel_room_units', 'status')) {
                return;
            }
        });

        Schema::create('hotel_guest_service_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 32);
            $table->string('request_type', 48);
            $table->string('priority', 16)->default('normal');
            $table->string('status', 32)->default('open');
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('cm_reservation_id')->nullable()->constrained('cm_reservations')->nullOnDelete();
            $table->foreignId('hotel_guest_id')->nullable()->constrained('hotel_guests')->nullOnDelete();
            $table->foreignId('hotel_room_unit_id')->nullable()->constrained('hotel_room_units')->nullOnDelete();
            $table->string('room_no', 64)->nullable();
            $table->string('department', 64)->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('completion_notes')->nullable();
            $table->timestamps();

            $table->unique(['hotel_id', 'reference'], 'hgsr_hotel_ref_uq');
            $table->index(['hotel_id', 'status', 'priority'], 'hgsr_status_prio_idx');
        });

        Schema::create('hotel_ops_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 32);
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('department', 64)->nullable();
            $table->string('priority', 16)->default('normal');
            $table->string('status', 32)->default('pending');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('completion_notes')->nullable();
            $table->string('source_type', 64)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->timestamps();

            $table->unique(['hotel_id', 'reference'], 'hops_task_ref_uq');
            $table->index(['hotel_id', 'status', 'due_at'], 'hops_task_status_due_idx');
            $table->index(['hotel_id', 'source_type', 'source_id'], 'hops_task_source_idx');
        });

        Schema::create('hotel_ops_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 32);
            $table->string('approval_type', 48);
            $table->string('status', 32)->default('pending');
            $table->string('title');
            $table->text('details')->nullable();
            $table->decimal('amount', 14, 2)->nullable();
            $table->string('currency', 8)->nullable();
            $table->string('subject_type', 64)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('payload')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();

            $table->unique(['hotel_id', 'reference'], 'hops_appr_ref_uq');
            $table->index(['hotel_id', 'status', 'approval_type'], 'hops_appr_status_type_idx');
        });

        Schema::create('hotel_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->string('asset_number', 64);
            $table->string('name');
            $table->string('category', 64)->nullable();
            $table->string('location', 128)->nullable();
            $table->foreignId('hotel_room_unit_id')->nullable()->constrained('hotel_room_units')->nullOnDelete();
            $table->date('purchase_date')->nullable();
            $table->decimal('purchase_cost', 14, 2)->nullable();
            $table->string('warranty_until', 64)->nullable();
            $table->string('supplier', 128)->nullable();
            $table->string('condition', 32)->default('good');
            $table->string('status', 32)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['hotel_id', 'asset_number'], 'hasset_num_uq');
            $table->index(['hotel_id', 'category', 'status'], 'hasset_cat_status_idx');
        });

        Schema::create('hotel_pm_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hotel_asset_id')->nullable()->constrained('hotel_assets')->nullOnDelete();
            $table->string('title');
            $table->string('category', 64)->nullable();
            $table->string('frequency', 32)->default('monthly');
            $table->unsignedSmallInteger('interval_days')->nullable();
            $table->date('next_due_on')->nullable();
            $table->date('last_completed_on')->nullable();
            $table->string('status', 32)->default('active');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->text('instructions')->nullable();
            $table->timestamps();

            $table->index(['hotel_id', 'status', 'next_due_on'], 'hpm_due_idx');
        });

        Schema::create('hotel_leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 32);
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('leave_type', 48);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->text('reason')->nullable();
            $table->string('status', 32)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();

            $table->unique(['hotel_id', 'reference'], 'hleav_ref_uq');
            $table->index(['hotel_id', 'status', 'starts_on'], 'hleav_status_idx');
        });

        Schema::table('hotel_pos_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('hotel_pos_orders', 'kitchen_status')) {
                $table->string('kitchen_status', 32)->nullable()->after('status');
                $table->timestamp('kitchen_accepted_at')->nullable()->after('kitchen_status');
                $table->timestamp('kitchen_ready_at')->nullable()->after('kitchen_accepted_at');
                $table->foreignId('kitchen_station_user_id')->nullable()->after('kitchen_ready_at')->constrained('users')->nullOnDelete();
            }
        });

        Schema::create('hotel_crm_leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 32);
            $table->string('name');
            $table->string('organization', 128)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 64)->nullable();
            $table->string('lead_type', 48)->default('guest');
            $table->string('source', 64)->nullable();
            $table->string('status', 32)->default('new');
            $table->decimal('estimated_value', 14, 2)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('next_follow_up_at')->nullable();
            $table->timestamps();

            $table->unique(['hotel_id', 'reference'], 'hcrm_ref_uq');
            $table->index(['hotel_id', 'status', 'lead_type'], 'hcrm_status_idx');
        });

        Schema::create('hotel_linen_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 32);
            $table->string('batch_type', 32)->default('house');
            $table->string('status', 32)->default('collected');
            $table->string('source_location', 128)->nullable();
            $table->foreignId('hotel_room_unit_id')->nullable()->constrained('hotel_room_units')->nullOnDelete();
            $table->foreignId('cm_reservation_id')->nullable()->constrained('cm_reservations')->nullOnDelete();
            $table->unsignedInteger('item_count')->default(0);
            $table->unsignedInteger('damaged_count')->default(0);
            $table->unsignedInteger('missing_count')->default(0);
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->timestamp('washed_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('distributed_at')->nullable();
            $table->timestamps();

            $table->unique(['hotel_id', 'reference'], 'hlinen_ref_uq');
            $table->index(['hotel_id', 'status'], 'hlinen_status_idx');
        });

        Schema::create('hotel_linen_batch_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_linen_batch_id')->constrained('hotel_linen_batches')->cascadeOnDelete();
            $table->string('item_type', 64);
            $table->unsignedInteger('quantity')->default(1);
            $table->string('condition', 32)->default('ok');
            $table->timestamps();

            $table->index(['hotel_linen_batch_id', 'item_type'], 'hlinen_item_type_idx');
        });

        Schema::create('hotel_it_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 32);
            $table->string('category', 48)->default('software');
            $table->string('priority', 16)->default('normal');
            $table->string('status', 32)->default('open');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('device_label', 128)->nullable();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamps();

            $table->unique(['hotel_id', 'reference'], 'hit_ref_uq');
            $table->index(['hotel_id', 'status', 'priority'], 'hit_status_prio_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_it_tickets');
        Schema::dropIfExists('hotel_linen_batch_items');
        Schema::dropIfExists('hotel_linen_batches');
        Schema::dropIfExists('hotel_crm_leads');

        if (Schema::hasColumn('hotel_pos_orders', 'kitchen_status')) {
            Schema::table('hotel_pos_orders', function (Blueprint $table) {
                $table->dropConstrainedForeignId('kitchen_station_user_id');
                $table->dropColumn(['kitchen_status', 'kitchen_accepted_at', 'kitchen_ready_at']);
            });
        }

        Schema::dropIfExists('hotel_leave_requests');
        Schema::dropIfExists('hotel_pm_schedules');
        Schema::dropIfExists('hotel_assets');
        Schema::dropIfExists('hotel_ops_approvals');
        Schema::dropIfExists('hotel_ops_tasks');
        Schema::dropIfExists('hotel_guest_service_requests');

        Schema::table('hotel_housekeeping_tasks', function (Blueprint $table) {
            if (Schema::hasColumn('hotel_housekeeping_tasks', 'inspection_status')) {
                $table->dropConstrainedForeignId('inspected_by');
                $table->dropColumn([
                    'inspection_status',
                    'inspection_checklist',
                    'inspection_notes',
                    'inspected_at',
                ]);
            }
        });
    }
};
