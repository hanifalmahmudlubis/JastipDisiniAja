<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->unsignedTinyInteger('rating_accuracy')->nullable();
            $table->unsignedTinyInteger('rating_communication')->nullable();
            $table->unsignedTinyInteger('rating_timeliness')->nullable();
            $table->unsignedTinyInteger('rating_packaging')->nullable();
            $table->text('comment')->nullable();
            $table->json('tags')->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->text('seller_reply')->nullable();
            $table->timestamp('seller_replied_at')->nullable();
            $table->unsignedTinyInteger('edit_count')->default(0);
            $table->timestamp('edited_at')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->unsignedInteger('helpful_count')->default(0);
            $table->timestamps();
            $table->index(['seller_id', 'is_hidden', 'rating']);
        });

        Schema::create('review_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->timestamps();
        });

        Schema::create('review_helpfuls', function (Blueprint $table) {
            $table->foreignId('review_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['review_id', 'user_id']);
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
    }

    public function down(): void
    {
        Schema::dropIfExists('buyer_ratings');
        Schema::dropIfExists('review_helpfuls');
        Schema::dropIfExists('review_photos');
        Schema::dropIfExists('reviews');
    }
};
