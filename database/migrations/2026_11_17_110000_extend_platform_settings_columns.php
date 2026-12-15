<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_settings', function (Blueprint $table) {
            $table->json('general')->nullable()->after('integrations');
            $table->json('branding')->nullable()->after('general');
            $table->json('security')->nullable()->after('branding');
            $table->json('communications')->nullable()->after('security');
            $table->json('hotel_defaults')->nullable()->after('communications');
            $table->json('backup')->nullable()->after('hotel_defaults');
            $table->json('billing')->nullable()->after('backup');
        });
    }

    public function down(): void
    {
        Schema::table('platform_settings', function (Blueprint $table) {
            $table->dropColumn([
                'general',
                'branding',
                'security',
                'communications',
                'hotel_defaults',
                'backup',
                'billing',
            ]);
        });
    }
};
