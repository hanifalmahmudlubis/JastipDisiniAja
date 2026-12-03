<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pickup_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 80);
            $table->text('address');
            $table->foreignId('city_id')->constrained('cities')->restrictOnDelete();
            $table->string('landmark_note')->nullable();
            $table->string('opening_hours', 120)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 30);
            $table->string('recipient_name', 80);
            $table->string('phone', 20);
            $table->string('province', 100);
            $table->foreignId('city_id')->constrained('cities')->restrictOnDelete();
            $table->string('district', 100);
            $table->string('postal_code', 10);
            $table->text('full_address');
            $table->boolean('is_default')->default(false);
            $table->string('rajaongkir_city_id', 20)->nullable();
            $table->string('biteship_area_id', 50)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
        Schema::dropIfExists('pickup_points');
    }
};
