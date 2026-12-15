<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hotel_room_photos', function (Blueprint $table) {
            $table->unsignedInteger('width')->nullable()->after('path');
            $table->unsignedInteger('height')->nullable()->after('width');
            $table->unsignedBigInteger('bytes')->nullable()->after('height');
        });

        $disk = Storage::disk('public');

        DB::table('hotel_room_photos')->orderBy('id')->chunkById(100, function ($photos) use ($disk) {
            foreach ($photos as $photo) {
                $path = ltrim(str_replace('\\', '/', (string) $photo->path), '/');
                if ($path === '' || ! $disk->exists($path)) {
                    continue;
                }

                $full = $disk->path($path);
                $size = @getimagesize($full);
                if (! is_array($size)) {
                    continue;
                }

                DB::table('hotel_room_photos')->where('id', $photo->id)->update([
                    'width' => (int) ($size[0] ?? 0) ?: null,
                    'height' => (int) ($size[1] ?? 0) ?: null,
                    'bytes' => @filesize($full) ?: null,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('hotel_room_photos', function (Blueprint $table) {
            $table->dropColumn(['width', 'height', 'bytes']);
        });
    }
};
