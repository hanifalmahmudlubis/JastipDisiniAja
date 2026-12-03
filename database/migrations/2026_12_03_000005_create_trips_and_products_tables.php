<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->string('title', 120);
            $table->foreignId('origin_city_id')->constrained('cities')->restrictOnDelete();
            $table->foreignId('destination_city_id')->constrained('cities')->restrictOnDelete();
            $table->date('depart_date');
            $table->date('return_date');
            $table->dateTime('close_order_at');
            $table->date('estimated_arrival_date');
            $table->unsignedInteger('quota_orders')->nullable();
            $table->unsignedInteger('quota_weight_gram')->nullable();
            $table->json('shipping_methods');
            $table->text('fee_policy');
            $table->text('description');
            $table->string('cover_path')->nullable();
            $table->string('status', 20)->default('draft');
            $table->string('status_before_hidden', 20)->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'destination_city_id', 'close_order_at']);
            $table->index(['seller_id', 'status']);
        });

        Schema::create('trip_pickup_points', function (Blueprint $table) {
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pickup_point_id')->constrained()->cascadeOnDelete();
            $table->primary(['trip_id', 'pickup_point_id']);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('estimated_price');
            $table->unsignedBigInteger('jastip_fee');
            $table->unsignedInteger('quota');
            $table->unsignedInteger('sold_count')->default(0);
            $table->unsignedInteger('weight_gram')->default(0);
            $table->string('variants')->nullable(); // "S, M, L"
            $table->string('note')->nullable();
            $table->string('status', 20)->default('active');
            $table->string('held_reason')->nullable();
            $table->boolean('is_custom')->default(false);
            $table->foreignId('custom_for_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['trip_id', 'status']);
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedTinyInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('products');
        Schema::dropIfExists('trip_pickup_points');
        Schema::dropIfExists('trips');
    }
};
