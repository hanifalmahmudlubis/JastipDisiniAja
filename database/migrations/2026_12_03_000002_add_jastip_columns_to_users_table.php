<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email');
            $table->string('role', 20)->default('buyer')->after('password')->index();
            $table->string('status', 20)->default('active')->after('role')->index();
            $table->timestamp('suspended_until')->nullable()->after('status');
            $table->string('suspension_reason', 255)->nullable()->after('suspended_until');
            $table->string('avatar_path')->nullable();
            $table->text('bio')->nullable();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->timestamp('anonymized_at')->nullable();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('city_id');
            $table->dropSoftDeletes();
            $table->dropColumn([
                'phone', 'role', 'status', 'suspended_until', 'suspension_reason', 'avatar_path', 'bio',
                'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'anonymized_at',
            ]);
        });
    }
};
