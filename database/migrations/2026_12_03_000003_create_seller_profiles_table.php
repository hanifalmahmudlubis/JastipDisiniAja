<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('shop_name', 80);
            $table->text('bio')->nullable();
            $table->string('phone', 20);
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->decimal('rating_avg', 2, 1)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->unsignedInteger('completed_orders_count')->default(0);
            $table->unsignedInteger('completed_trips_count')->default(0);
            $table->unsignedInteger('avg_response_minutes')->nullable();
            $table->decimal('dispute_rate', 5, 4)->default(0);
            $table->boolean('is_trusted')->default(false);
            $table->string('bank_name', 50);
            $table->string('bank_account_no', 30);
            $table->string('bank_account_name', 80);
            $table->string('verification_status', 20)->default('pending')->index();
            $table->string('rejection_reason')->nullable();
            $table->string('id_document_path')->nullable(); // disk private
            $table->string('selfie_path')->nullable();      // disk private
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_profiles');
    }
};
