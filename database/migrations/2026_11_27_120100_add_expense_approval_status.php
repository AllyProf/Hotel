<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hotel_expenses', function (Blueprint $table) {
            if (! Schema::hasColumn('hotel_expenses', 'approval_status')) {
                $table->string('approval_status', 32)->default('approved')->after('paid_type');
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('hotel_expenses', 'approval_status')) {
            Schema::table('hotel_expenses', function (Blueprint $table) {
                $table->dropColumn('approval_status');
            });
        }
    }
};