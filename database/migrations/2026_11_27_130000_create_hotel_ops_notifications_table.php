<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotel_ops_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('audience', 64)->nullable();
            $table->string('type', 64);
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('link_route', 128)->nullable();
            $table->json('link_params')->nullable();
            $table->string('source_type', 128)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['hotel_id', 'read_at'], 'hops_notif_hotel_read_idx');
            $table->index(['hotel_id', 'user_id'], 'hops_notif_hotel_user_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_ops_notifications');
    }
};