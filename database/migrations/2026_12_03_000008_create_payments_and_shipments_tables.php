<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('type', 20); // payment | adjustment | refund
            $table->unsignedBigInteger('amount');
            $table->string('proof_path')->nullable(); // disk private
            $table->timestamp('proof_uploaded_at')->nullable();
            $table->string('status', 20)->default('waiting');
            $table->string('rejection_reason')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('buyer_confirmed_at')->nullable();
            $table->timestamp('buyer_rejected_at')->nullable();
            // Kolom integrasi (PRD §5.13) — null selama mode manual
            $table->string('provider', 20)->default('manual');
            $table->string('provider_ref', 100)->nullable();
            $table->string('payment_url')->nullable();
            $table->string('va_number', 50)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'type', 'status']);
            $table->index(['provider', 'provider_ref']);
        });

        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->string('method', 20); // pickup | delivery
            $table->string('courier', 50)->nullable();
            $table->string('tracking_no', 60)->nullable();
            $table->unsignedBigInteger('shipping_cost')->default(0);
            $table->string('package_photo_path')->nullable();
            $table->foreignId('pickup_point_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('ready_for_pickup_at')->nullable();
            $table->string('pickup_schedule', 120)->nullable();
            $table->string('pickup_code_hash')->nullable();
            $table->string('pickup_code_nonce', 64)->nullable();
            $table->unsignedTinyInteger('pickup_code_attempts')->default(0);
            $table->timestamp('pickup_locked_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            // Kolom integrasi (PRD §5.13)
            $table->string('provider', 20)->default('manual');
            $table->string('courier_code', 20)->nullable();
            $table->string('service_code', 30)->nullable();
            $table->string('provider_ref', 100)->nullable();
            $table->string('label_url')->nullable();
            $table->json('tracking_events')->nullable();
            $table->timestamp('last_tracked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('payments');
    }
};
