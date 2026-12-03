<?php

namespace Database\Factories;

use App\Enums\ShippingMethod;
use App\Enums\TripStatus;
use App\Models\City;
use App\Models\PickupPoint;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Trip>
 */
class TripFactory extends Factory
{
    public function definition(): array
    {
        $depart = now()->addDays(fake()->numberBetween(5, 20))->startOfDay();

        return [
            'seller_id' => User::factory()->seller(),
            'title' => 'Jastip '.fake()->city().' — oleh-oleh & fashion',
            'origin_city_id' => City::factory(),
            'destination_city_id' => City::factory(),
            'depart_date' => $depart,
            'return_date' => $depart->copy()->addDays(4),
            'close_order_at' => $depart->copy()->subDay()->setTime(20, 0),
            'estimated_arrival_date' => $depart->copy()->addDays(7),
            'quota_orders' => null,
            'quota_weight_gram' => null,
            // Default hanya kurir: metode pickup wajib punya titik ambil (pakai state withPickup()).
            'shipping_methods' => [ShippingMethod::Courier->value],
            'fee_policy' => 'Fee 10% dari harga barang, minimal Rp10.000/item.',
            'description' => fake()->paragraph(),
            'status' => TripStatus::Draft,
        ];
    }

    public function open(): static
    {
        return $this->state(fn () => ['status' => TripStatus::Open, 'published_at' => now()]);
    }

    /** Trip dengan metode kurir + ambil di tempat, lengkap dengan satu titik ambil milik penjual. */
    public function withPickup(): static
    {
        return $this->state(fn () => [
            'shipping_methods' => [ShippingMethod::Courier->value, ShippingMethod::Pickup->value],
        ])->afterCreating(function (Trip $trip) {
            $trip->pickupPoints()->attach(
                PickupPoint::factory()->create(['seller_id' => $trip->seller_id, 'city_id' => $trip->destination_city_id])
            );
        });
    }

    public function status(TripStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
