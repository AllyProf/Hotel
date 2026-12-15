<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hotel_departments', function (Blueprint $table) {
            if (! Schema::hasColumn('hotel_departments', 'code')) {
                $table->string('code', 16)->nullable()->after('name');
            }
            if (! Schema::hasColumn('hotel_departments', 'department_type')) {
                $table->string('department_type', 48)->nullable()->after('code');
            }
            if (! Schema::hasColumn('hotel_departments', 'description')) {
                $table->text('description')->nullable()->after('department_type');
            }
        });

        Schema::table('hotel_departments', function (Blueprint $table) {
            $table->unique(['hotel_id', 'code'], 'hdept_hotel_code_uq');
        });
    }

    public function down(): void
    {
        Schema::table('hotel_departments', function (Blueprint $table) {
            $table->dropUnique('hdept_hotel_code_uq');
            foreach (['description', 'department_type', 'code'] as $column) {
                if (Schema::hasColumn('hotel_departments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
