<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_activity_logs', function (Blueprint $table) {
            if (! Schema::hasColumn('platform_activity_logs', 'impersonator_user_id')) {
                $table->foreignId('impersonator_user_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('platform_activity_logs', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('hotel_id')->constrained('branches')->nullOnDelete();
            }
            if (! Schema::hasColumn('platform_activity_logs', 'request_id')) {
                $table->uuid('request_id')->nullable()->after('user_agent');
            }
            if (! Schema::hasColumn('platform_activity_logs', 'occurred_at')) {
                $table->timestamp('occurred_at')->nullable()->after('request_id');
            }
        });

        if (Schema::hasColumn('platform_activity_logs', 'occurred_at')) {
            DB::table('platform_activity_logs')->whereNull('occurred_at')->update([
                'occurred_at' => DB::raw('created_at'),
            ]);
        }

        Schema::table('platform_activity_logs', function (Blueprint $table) {
            $table->index(['user_id', 'occurred_at'], 'pal_user_occurred_idx');
            $table->index(['request_id'], 'pal_request_idx');
            $table->index(['subject_type', 'subject_id'], 'pal_subject_idx');
        });

        Schema::table('hotel_logs', function (Blueprint $table) {
            if (! Schema::hasColumn('hotel_logs', 'actor_user_id')) {
                $table->foreignId('actor_user_id')->nullable()->after('changed_by')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('hotel_logs', 'request_id')) {
                $table->uuid('request_id')->nullable()->after('actor_user_id');
            }
            if (! Schema::hasColumn('hotel_logs', 'audit_event_id')) {
                $table->unsignedBigInteger('audit_event_id')->nullable()->after('request_id');
            }
        });

        if (! Schema::hasTable('hotel_audit_events')) {
            Schema::create('hotel_audit_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('impersonator_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('event', 100);
                $table->string('category', 40)->default('system');
                $table->string('subject_type', 120)->nullable();
                $table->unsignedBigInteger('subject_id')->nullable();
                $table->string('subject_display', 180)->nullable();
                $table->string('summary', 255);
                $table->json('properties')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->uuid('request_id')->nullable();
                $table->timestamp('occurred_at')->useCurrent();
                $table->timestamps();

                $table->index(['hotel_id', 'occurred_at'], 'hae_hotel_occurred_idx');
                $table->index(['hotel_id', 'event'], 'hae_hotel_event_idx');
                $table->index(['hotel_id', 'category', 'occurred_at'], 'hae_hotel_category_idx');
                $table->index(['subject_type', 'subject_id'], 'hae_subject_idx');
                $table->index(['actor_user_id', 'occurred_at'], 'hae_actor_occurred_idx');
                $table->index(['request_id'], 'hae_request_idx');
            });
        }

        if (Schema::hasColumn('hotel_logs', 'audit_event_id') && Schema::hasTable('hotel_audit_events')) {
            Schema::table('hotel_logs', function (Blueprint $table) {
                $table->foreign('audit_event_id')->references('id')->on('hotel_audit_events')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hotel_logs') && Schema::hasColumn('hotel_logs', 'audit_event_id')) {
            Schema::table('hotel_logs', function (Blueprint $table) {
                $table->dropForeign(['audit_event_id']);
                $cols = array_values(array_filter([
                    Schema::hasColumn('hotel_logs', 'audit_event_id') ? 'audit_event_id' : null,
                    Schema::hasColumn('hotel_logs', 'request_id') ? 'request_id' : null,
                    Schema::hasColumn('hotel_logs', 'actor_user_id') ? 'actor_user_id' : null,
                ]));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        Schema::dropIfExists('hotel_audit_events');

        Schema::table('platform_activity_logs', function (Blueprint $table) {
            foreach (['pal_user_occurred_idx', 'pal_request_idx', 'pal_subject_idx'] as $index) {
                try {
                    $table->dropIndex($index);
                } catch (\Throwable) {
                }
            }

            if (Schema::hasColumn('platform_activity_logs', 'impersonator_user_id')) {
                $table->dropForeign(['impersonator_user_id']);
            }
            if (Schema::hasColumn('platform_activity_logs', 'branch_id')) {
                $table->dropForeign(['branch_id']);
            }

            $drop = array_values(array_filter([
                Schema::hasColumn('platform_activity_logs', 'impersonator_user_id') ? 'impersonator_user_id' : null,
                Schema::hasColumn('platform_activity_logs', 'branch_id') ? 'branch_id' : null,
                Schema::hasColumn('platform_activity_logs', 'request_id') ? 'request_id' : null,
                Schema::hasColumn('platform_activity_logs', 'occurred_at') ? 'occurred_at' : null,
            ]));
            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
