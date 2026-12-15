<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hotels', function (Blueprint $table) {
            $table->string('legal_name')->nullable()->after('display_name');
            $table->string('logo_path')->nullable()->after('legal_name');
            $table->string('property_type', 64)->nullable()->after('logo_path');
            $table->unsignedTinyInteger('star_rating')->nullable()->after('property_type');
        });

        Schema::table('hotel_settings', function (Blueprint $table) {
            $table->json('operations')->nullable()->after('reservation');
            $table->json('guest')->nullable()->after('operations');
        });
    }

    public function down(): void
    {
        Schema::table('hotels', function (Blueprint $table) {
            $table->dropColumn(['legal_name', 'logo_path', 'property_type', 'star_rating']);
        });

        Schema::table('hotel_settings', function (Blueprint $table) {
            $table->dropColumn(['operations', 'guest']);
        });
    }
};
