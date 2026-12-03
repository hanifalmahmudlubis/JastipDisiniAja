<?php

namespace Database\Factories;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'JT-'.now()->format('Ymd').'-'.fake()->unique()->numerify('####'),
            'buyer_id' => User::factory(),
            'trip_id' => Trip::factory()->open(),
            'seller_id' => fn (array $attributes) => Trip::find($attributes['trip_id'])->seller_id,
            'status' => OrderStatus::PendingPayment,
            'subtotal_estimated' => 100000,
            'fee_total' => 10000,
            'shipping_cost' => 0,
            'adjustment_total' => 0,
            'grand_total' => 110000,
            'fulfillment_method' => FulfillmentMethod::Pickup,
            'payment_due_at' => now()->addDay(),
            'status_changed_at' => now(),
        ];
    }

    public function status(OrderStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }

    public function delivery(): static
    {
        return $this->state(fn () => [
            'fulfillment_method' => FulfillmentMethod::Delivery,
            'address_snapshot' => [
                'recipient_name' => fake()->name(),
                'phone' => '081234567890',
                'full_address' => fake()->address(),
            ],
        ]);
    }
}
