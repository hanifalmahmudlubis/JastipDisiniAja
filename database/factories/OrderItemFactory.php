<?php

namespace Database\Factories;

use App\Enums\ItemStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'product_id' => fn (array $a) => Product::factory()->create([
                'trip_id' => Order::find($a['order_id'])->trip_id,
            ])->id,
            'product_name_snapshot' => fn (array $a) => Product::find($a['product_id'])->name,
            'variant' => null,
            'qty' => 1,
            'estimated_price' => 100000,
            'jastip_fee' => 10000,
            'weight_gram' => 300,
            'status' => ItemStatus::Active,
        ];
    }
}
