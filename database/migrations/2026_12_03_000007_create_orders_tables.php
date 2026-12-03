<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_sequences', function (Blueprint $table) {
            $table->date('date')->primary();
            $table->unsignedInteger('last_number')->default(0);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique(); // JT-20261203-0001
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('trip_id')->constrained()->restrictOnDelete();
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 30)->default('pending_payment');
            $table->unsignedBigInteger('subtotal_estimated')->default(0);
            $table->unsignedBigInteger('fee_total')->default(0);
            $table->unsignedBigInteger('shipping_cost')->default(0);
            $table->bigInteger('adjustment_total')->default(0); // bisa negatif bila lebih murah
            $table->unsignedBigInteger('grand_total')->default(0);
            $table->string('fulfillment_method', 20);
            $table->foreignId('pickup_point_id')->nullable()->constrained()->nullOnDelete();
            $table->json('address_snapshot')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('payment_due_at')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['buyer_id', 'status']);
            $table->index(['seller_id', 'status']);
            $table->index(['trip_id', 'status']);
            $table->index(['status', 'payment_due_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('product_name_snapshot', 120);
            $table->string('variant', 50)->nullable();
            $table->unsignedInteger('qty');
            $table->unsignedBigInteger('estimated_price');
            $table->unsignedBigInteger('actual_price')->nullable();
            $table->unsignedBigInteger('jastip_fee');
            $table->unsignedInteger('weight_gram')->default(0);
            $table->string('receipt_photo_path')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); // null = sistem
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['order_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('order_sequences');
    }
};
