<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('employee_id', 64)->nullable()->after('name');
            $table->string('first_name', 120)->nullable()->after('employee_id');
            $table->string('middle_name', 120)->nullable()->after('first_name');
            $table->string('last_name', 120)->nullable()->after('middle_name');
            $table->string('job_title', 160)->nullable()->after('last_name');
            $table->string('gender', 32)->nullable()->after('job_title');
            $table->string('account_status', 32)->default('active')->after('is_active');
            $table->timestamp('invited_at')->nullable()->after('account_status');
            $table->timestamp('last_login_at')->nullable()->after('invited_at');
            $table->unsignedTinyInteger('failed_login_attempts')->default(0)->after('last_login_at');
            $table->timestamp('locked_until')->nullable()->after('failed_login_attempts');

            $table->unique(['hotel_id', 'employee_id'], 'users_hotel_employee_unique');
            $table->index(['hotel_id', 'account_status'], 'users_hotel_status_idx');
        });

        DB::table('users')
            ->where('is_active', false)
            ->where(function ($query) {
                $query->whereNull('role')
                    ->orWhere('role', '<>', 'platform_owner');
            })
            ->update(['account_status' => 'inactive']);

        Schema::table('hotel_departments', function (Blueprint $table) {
            $table->foreignId('manager_user_id')
                ->nullable()
                ->after('hotel_id')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('hotel_departments', function (Blueprint $table) {
            $table->dropForeign(['manager_user_id']);
            $table->dropColumn('manager_user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_hotel_employee_unique');
            $table->dropIndex('users_hotel_status_idx');
            $table->dropColumn([
                'employee_id',
                'first_name',
                'middle_name',
                'last_name',
                'job_title',
                'gender',
                'account_status',
                'invited_at',
                'last_login_at',
                'failed_login_attempts',
                'locked_until',
            ]);
        });
    }
};
