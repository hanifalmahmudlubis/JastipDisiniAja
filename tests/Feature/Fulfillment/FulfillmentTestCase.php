<?php

namespace Tests\Feature\Fulfillment;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Trip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

abstract class FulfillmentTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    /**
     * Order berstatus tertentu dengan dua item: A (2 × Rp100.000 + fee 10.000) dan B (1 × Rp50.000 + fee 5.000).
     */
    protected function orderWithItems(OrderStatus $status = OrderStatus::Paid, FulfillmentMethod $method = FulfillmentMethod::Pickup): Order
    {
        $trip = $method === FulfillmentMethod::Pickup
            ? Trip::factory()->open()->withPickup()->create()
            : Trip::factory()->open()->create();

        $order = Order::factory()->for($trip)->status($status)->create([
            'seller_id' => $trip->seller_id,
            'fulfillment_method' => $method,
            'pickup_point_id' => $method === FulfillmentMethod::Pickup ? $trip->pickupPoints()->first()->id : null,
            'address_snapshot' => $method === FulfillmentMethod::Delivery ? ['recipient_name' => 'Hanif', 'full_address' => 'Jl. A'] : null,
            'subtotal_estimated' => 250000,
            'fee_total' => 25000,
            'grand_total' => 275000,
        ]);

        $a = Product::factory()->for($trip)->quota(10, 2)->create(['name' => 'Kaos A']);
        $b = Product::factory()->for($trip)->quota(10, 1)->create(['name' => 'Kue B']);
        OrderItem::factory()->for($order)->create(['product_id' => $a->id, 'product_name_snapshot' => 'Kaos A', 'qty' => 2, 'estimated_price' => 100000, 'jastip_fee' => 10000]);
        OrderItem::factory()->for($order)->create(['product_id' => $b->id, 'product_name_snapshot' => 'Kue B', 'qty' => 1, 'estimated_price' => 50000, 'jastip_fee' => 5000]);

        return $order->fresh(['items', 'seller', 'buyer']);
    }
}
