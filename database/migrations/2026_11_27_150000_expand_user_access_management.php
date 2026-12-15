<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'archived_at')) {
                $table->timestamp('archived_at')->nullable();
            }
            if (! Schema::hasColumn('users', 'invitation_expires_at')) {
                $table->timestamp('invitation_expires_at')->nullable();
            }
            if (! Schema::hasColumn('users', 'invitation_sent_at')) {
                $table->timestamp('invitation_sent_at')->nullable();
            }
            if (! Schema::hasColumn('users', 'invitation_accepted_at')) {
                $table->timestamp('invitation_accepted_at')->nullable();
            }
            if (! Schema::hasColumn('users', 'invitation_revoked_at')) {
                $table->timestamp('invitation_revoked_at')->nullable();
            }
            if (! Schema::hasColumn('users', 'invitation_delivery_status')) {
                $table->string('invitation_delivery_status')->nullable();
            }
            if (! Schema::hasColumn('users', 'invitation_delivery_error')) {
                $table->text('invitation_delivery_error')->nullable();
            }
            if (! Schema::hasColumn('users', 'invitation_resend_count')) {
                $table->unsignedInteger('invitation_resend_count')->default(0);
            }
            if (! Schema::hasColumn('users', 'two_factor_enabled')) {
                $table->boolean('two_factor_enabled')->default(false);
            }
            if (! Schema::hasColumn('users', 'notification_preferences')) {
                $table->json('notification_preferences')->nullable();
            }
            if (! Schema::hasColumn('users', 'last_login_ip')) {
                $table->string('last_login_ip', 45)->nullable();
            }
        });

        if (! Schema::hasTable('hotel_login_attempts')) {
            Schema::create('hotel_login_attempts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hotel_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('email');
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->boolean('succeeded')->default(false);
                $table->string('failure_reason')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['hotel_id', 'created_at']);
                $table->index('email');
                $table->index('user_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_login_attempts');

        Schema::table('users', function (Blueprint $table) {
            $columns = [
                'archived_at',
                'invitation_expires_at',
                'invitation_sent_at',
                'invitation_accepted_at',
                'invitation_revoked_at',
                'invitation_delivery_status',
                'invitation_delivery_error',
                'invitation_resend_count',
                'two_factor_enabled',
                'notification_preferences',
                'last_login_ip',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};