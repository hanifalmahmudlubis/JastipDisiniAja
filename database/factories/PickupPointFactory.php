<?php

namespace Database\Factories;

use App\Models\City;
use App\Models\PickupPoint;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PickupPoint>
 */
class PickupPointFactory extends Factory
{
    public function definition(): array
    {
        return [
            'seller_id' => User::factory()->seller(),
            'name' => 'Rumah '.fake()->firstName(),
            'address' => fake()->streetAddress(),
            'city_id' => City::factory(),
            'landmark_note' => 'Depan masjid, pagar hijau',
            'opening_hours' => 'Senin–Sabtu 09.00–17.00',
            'is_active' => true,
        ];
    }
}
