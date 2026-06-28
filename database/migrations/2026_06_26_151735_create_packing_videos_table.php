<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('packing_videos', function (Blueprint $table) {
            $table->id();
            $table->string('barcode_id'); // ID Barcode
            $table->string('video_path'); // Lokasi file video
            $table->timestamps();         // Tanggal & waktu record otomatis
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packing_videos');
    }
};