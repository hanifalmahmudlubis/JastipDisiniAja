<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Galeri penjual (revisi 5 Des 2026): gambar yang diunggah penjual tampil di beranda pembeli,
 * dan bila dikaitkan ke satu jastip dipakai sebagai gambar kartu jastip itu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('trip_id')->nullable()->constrained('trips')->nullOnDelete();
            $table->string('path');
            $table->string('caption', 120)->nullable();
            $table->timestamps();
            $table->index(['seller_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_images');
    }
};
