<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique(); // kode wilayah Kemendagri, mis. 12.71
            $table->string('province_code', 4)->index();
            $table->string('province_name', 100);
            $table->string('name', 100);
            $table->string('type', 10); // kota | kabupaten
            $table->string('rajaongkir_city_id', 20)->nullable();
            $table->string('biteship_area_id', 50)->nullable();
            $table->index('name');
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 100)->unique();
            $table->boolean('is_restricted')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
        Schema::dropIfExists('cities');
    }
};
