<?php

namespace Tests\Feature\Scheduler;

use App\Enums\OrderStatus;
use App\Enums\TripStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SchedulerTest extends TestCase
{
    use RefreshDatabase;

    public function test_unpaid_orders_past_due_are_cancelled_by_system_and_quota_released(): void
    {
        $order = Order::factory()->create(['payment_due_at' => now()->subMinute()]);
        $product = Product::factory()->for($order->trip)->quota(5, 2)->create();
        OrderItem::factory()->for($order)->create(['product_id' => $product->id, 'qty' => 2]);
        $fresh = Order::factory()->create(['payment_due_at' => now()->addHour()]);

        Artisan::call('jastip:cancel-unpaid');

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertNull($order->histories()->latest('id')->first()->actor_id);
        $this->assertSame(0, $product->fresh()->sold_count);
        $this->assertSame(OrderStatus::PendingPayment, $fresh->fresh()->status);
    }

    public function test_open_trips_past_close_time_are_closed(): void
    {
        $expired = Trip::factory()->open()->create(['close_order_at' => now()->subMinute()]);
        $active = Trip::factory()->open()->create(['close_order_at' => now()->addHour()]);

        Artisan::call('jastip:close-expired-trips');

        $this->assertSame(TripStatus::Closed, $expired->fresh()->status);
        $this->assertSame(TripStatus::Open, $active->fresh()->status);
    }

    public function test_commands_are_scheduled(): void
    {
        $events = collect(app(Schedule::class)->events())->map->command->implode(' ');

        $this->assertStringContainsString('jastip:cancel-unpaid', $events);
        $this->assertStringContainsString('jastip:close-expired-trips', $events);
    }

    public function test_cancelling_trip_cancels_unpaid_and_refunds_paid_orders(): void
    {
        $seller = User::factory()->seller()->create();
        $trip = Trip::factory()->for($seller, 'seller')->open()->create();
        $unpaid = Order::factory()->for($trip)->create(['seller_id' => $seller->id]);
        $waiting = Order::factory()->for($trip)->status(OrderStatus::WaitingVerification)->create(['seller_id' => $seller->id]);
        $paid = Order::factory()->for($trip)->status(OrderStatus::Paid)->create(['seller_id' => $seller->id]);

        $this->actingAs($seller)->post("/seller/trips/{$trip->id}/cancel", ['reason' => 'Penerbangan dibatalkan'])->assertRedirect();

        $this->assertSame(TripStatus::Cancelled, $trip->fresh()->status);
        $this->assertSame(OrderStatus::Cancelled, $unpaid->fresh()->status);
        $this->assertSame(OrderStatus::RefundRequested, $waiting->fresh()->status);
        $this->assertSame(OrderStatus::RefundRequested, $paid->fresh()->status);
    }
}
