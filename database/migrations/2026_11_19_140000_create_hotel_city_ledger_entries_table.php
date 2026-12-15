<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotel_city_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hotel_company_id')->constrained('hotel_companies')->cascadeOnDelete();
            $table->foreignId('cm_reservation_id')->nullable()->constrained('cm_reservations')->nullOnDelete();
            $table->date('business_date')->nullable();
            $table->string('type', 32); // charge|payment|adjustment
            $table->string('reference', 80)->nullable();
            $table->string('description')->nullable();
            $table->decimal('amount', 14, 2); // + increases AR, - reduces AR
            $table->string('currency', 8)->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['hotel_id', 'hotel_company_id']);
            $table->index(['hotel_id', 'business_date']);
            $table->index(['hotel_company_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_city_ledger_entries');
    }
};
