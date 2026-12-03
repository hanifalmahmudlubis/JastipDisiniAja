<?php

namespace Database\Factories;

use App\Models\City;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<City>
 */
class CityFactory extends Factory
{
    public function definition(): array
    {
        $province = fake()->numberBetween(11, 94);

        return [
            'code' => $province.'.'.fake()->unique()->numerify('##'),
            'province_code' => (string) $province,
            'province_name' => fake()->state(),
            'name' => 'Kota '.fake()->unique()->city(),
            'type' => 'kota',
        ];
    }
}
