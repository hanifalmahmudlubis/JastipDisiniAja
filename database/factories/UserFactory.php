<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\SellerProfile;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '08'.fake()->numerify('##########'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => UserRole::Buyer,
            'status' => UserStatus::Active,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    /** Penjual terverifikasi (role seller + profil approved). */
    public function seller(): static
    {
        return $this->state(fn () => ['role' => UserRole::Seller])
            ->has(SellerProfile::factory()->approved(), 'sellerProfile');
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => UserRole::Admin]);
    }

    public function suspended(?CarbonInterface $until = null): static
    {
        return $this->state(fn () => [
            'status' => UserStatus::Suspended,
            'suspended_until' => $until ?? now()->addDays(3),
            'suspension_reason' => 'Melanggar aturan komunitas',
        ]);
    }

    public function banned(): static
    {
        return $this->state(fn () => [
            'status' => UserStatus::Banned,
            'suspension_reason' => 'Penipuan',
        ]);
    }
}
