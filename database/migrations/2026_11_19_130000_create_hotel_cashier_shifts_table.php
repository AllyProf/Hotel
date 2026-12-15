<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotel_cashier_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('opened_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('open'); // open|closed
            $table->string('outlet', 40)->default('front_desk');
            $table->date('business_date')->nullable();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->decimal('opening_float', 14, 2)->default(0);
            $table->decimal('closing_cash_counted', 14, 2)->nullable();
            $table->decimal('expected_cash', 14, 2)->nullable();
            $table->decimal('expected_card', 14, 2)->nullable();
            $table->decimal('expected_transfer', 14, 2)->nullable();
            $table->decimal('expected_other', 14, 2)->nullable();
            $table->decimal('cash_variance', 14, 2)->nullable();
            $table->unsignedInteger('payment_count')->default(0);
            $table->text('opening_notes')->nullable();
            $table->text('closing_notes')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['hotel_id', 'status']);
            $table->index(['hotel_id', 'business_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_cashier_shifts');
    }
};
