<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->restrictOnDelete();
            $table->morphs('reportable');
            $table->string('reason', 20);
            $table->text('description')->nullable();
            $table->string('evidence_path')->nullable(); // disk private
            $table->string('status', 20)->default('open')->index();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_note')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('opened_by')->constrained('users')->restrictOnDelete();
            $table->string('reason', 50);
            $table->text('description');
            $table->string('status', 20)->default('open')->index();
            $table->string('decision', 20)->nullable();
            $table->unsignedBigInteger('refund_amount')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('decision_note')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('banned_words', function (Blueprint $table) {
            $table->id();
            $table->string('word', 80)->unique();
            $table->timestamps();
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

    public function down(): void
    {
        Schema::dropIfExists('custom_requests');
        Schema::dropIfExists('banned_words');
        Schema::dropIfExists('disputes');
        Schema::dropIfExists('reports');
    }
};
