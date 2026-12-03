<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\Trip;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'trip_id' => Trip::factory(),
            'category_id' => Category::factory(),
            'name' => ucfirst(fake()->words(3, true)),
            'description' => fake()->sentence(),
            'estimated_price' => fake()->numberBetween(2, 50) * 5000,
            'jastip_fee' => 10000,
            'quota' => 10,
            'sold_count' => 0,
            'weight_gram' => 300,
            'variants' => null,
            'status' => ProductStatus::Active,
        ];
    }

    public function quota(int $quota, int $sold = 0): static
    {
        return $this->state(fn () => ['quota' => $quota, 'sold_count' => $sold]);
    }
}
