<?php

namespace Database\Factories;

use App\Enums\VerificationStatus;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SellerProfile>
 */
class SellerProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'shop_name' => 'Jastip '.fake()->firstName(),
            'bio' => fake()->sentence(),
            'phone' => '08'.fake()->numerify('##########'),
            'bank_name' => fake()->randomElement(['BCA', 'BRI', 'BNI', 'Mandiri']),
            'bank_account_no' => fake()->numerify('##########'),
            'bank_account_name' => fake()->name(),
            'verification_status' => VerificationStatus::Pending,
            'submitted_at' => now(),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'verification_status' => VerificationStatus::Approved,
            'verified_at' => now(),
        ]);
    }
}
