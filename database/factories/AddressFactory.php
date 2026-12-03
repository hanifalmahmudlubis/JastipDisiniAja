<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\City;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'label' => 'Rumah',
            'recipient_name' => fake()->name(),
            'phone' => '08'.fake()->numerify('##########'),
            'province' => 'Sumatera Utara',
            'city_id' => City::factory(),
            'district' => 'Medan Baru',
            'postal_code' => '20153',
            'full_address' => fake()->streetAddress(),
            'is_default' => false,
        ];
    }
}
