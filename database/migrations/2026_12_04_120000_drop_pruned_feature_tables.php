<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi 4 Des 2026: fitur di luar alur inti dipangkas (request custom, rating pembeli,
 * bookmark, ikuti penjual, langganan kota). down() membuat ulang tabelnya bila perlu dikembalikan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('custom_requests');
        Schema::dropIfExists('buyer_ratings');
        Schema::dropIfExists('bookmarks');
        Schema::dropIfExists('city_subscriptions');
        Schema::dropIfExists('follows');
    }

    public function down(): void
    {
        Schema::create('follows', function (Blueprint $table) {
            $table->foreignId('follower_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['follower_id', 'seller_id']);
            $table->index('seller_id');
        });
        Schema::create('city_subscriptions', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('city_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['user_id', 'city_id']);
            $table->index('city_id');
        });
        Schema::create('bookmarks', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->timestamp('closing_reminded_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['user_id', 'trip_id']);
        });
        Schema::create('buyer_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('rating_payment');
            $table->unsignedTinyInteger('rating_communication');
            $table->string('note', 500)->nullable();
            $table->timestamps();
            $table->index('buyer_id');
        });
        Schema::create('custom_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('reference_url', 500)->nullable();
            $table->unsignedInteger('qty')->default(1);
            $table->string('status', 20)->default('pending');
            $table->unsignedBigInteger('quoted_price')->nullable();
            $table->unsignedBigInteger('quoted_fee')->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('rejection_reason')->nullable();
            $table->timestamps();
            $table->index(['trip_id', 'status']);
        });
    }
};
