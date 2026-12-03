<?php

namespace Tests\Feature\Models;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\TripStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_trip_has_products_seller_and_cities(): void
    {
        $trip = Trip::factory()->open()->has(Product::factory()->count(2))->create();

        $this->assertSame(2, $trip->products()->count());
        $this->assertTrue($trip->seller->isSeller());
        $this->assertNotNull($trip->destinationCity);
        $this->assertNotNull($trip->originCity);
        $this->assertSame(TripStatus::Open, $trip->status);
        $this->assertTrue($trip->seller->trips->contains($trip));
    }

    public function test_order_belongs_to_buyer_seller_trip_and_has_items(): void
    {
        $buyer = User::factory()->create();
        $order = Order::factory()->for($buyer, 'buyer')->status(OrderStatus::Paid)->create();
        OrderItem::factory()->for($order)->create();

        $this->assertTrue($order->buyer->is($buyer));
        $this->assertTrue($order->seller->is($order->trip->seller));
        $this->assertSame(1, $order->items()->count());
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertSame(FulfillmentMethod::Pickup, $order->fulfillment_method);
        $this->assertTrue($buyer->orders->contains($order));
    }

    public function test_factory_states_for_roles(): void
    {
        $this->assertTrue(User::factory()->seller()->create()->isSeller());
        $this->assertTrue(User::factory()->admin()->create()->isAdmin());
        $this->assertFalse(User::factory()->create()->isSeller());
        $this->assertFalse(User::factory()->suspended()->create()->isActive());
        $this->assertTrue(User::factory()->create()->isActive());
    }

    public function test_suspension_expired_counts_as_active(): void
    {
        $user = User::factory()->suspended(now()->subMinute())->create();

        $this->assertTrue($user->isActive());
    }
}
