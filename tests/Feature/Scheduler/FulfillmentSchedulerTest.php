<?php

namespace Tests\Feature\Scheduler;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\TripStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Shipment;
use App\Models\Trip;
use App\Notifications\PickupReminderNotification;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class FulfillmentSchedulerTest extends TestCase
{
    use RefreshDatabase;

    public function test_shipped_orders_auto_delivered_after_seven_days(): void
    {
        $old = Order::factory()->status(OrderStatus::Shipped)->create(['status_changed_at' => now()->subDays(8)]);
        $fresh = Order::factory()->status(OrderStatus::Shipped)->create(['status_changed_at' => now()->subDays(2)]);

        Artisan::call('jastip:auto-confirm-delivered');

        $this->assertSame(OrderStatus::Delivered, $old->fresh()->status);
        $this->assertSame(OrderStatus::Shipped, $fresh->fresh()->status);
    }

    public function test_delivered_orders_auto_completed_after_complaint_window(): void
    {
        $old = Order::factory()->status(OrderStatus::Delivered)->create(['delivered_at' => now()->subDays(3)]);
        $fresh = Order::factory()->status(OrderStatus::Delivered)->create(['delivered_at' => now()->subHours(5)]);

        Artisan::call('jastip:auto-complete');

        $this->assertSame(OrderStatus::Completed, $old->fresh()->status);
        $this->assertSame(OrderStatus::Delivered, $fresh->fresh()->status);
    }

    public function test_refund_auto_confirmed_three_days_after_proof(): void
    {
        $order = Order::factory()->status(OrderStatus::RefundRequested)->create();
        Payment::query()->forceCreate(['order_id' => $order->id, 'type' => PaymentType::Refund, 'amount' => 1000, 'status' => PaymentStatus::Waiting,
            'provider' => 'manual', 'proof_path' => 'x', 'proof_uploaded_at' => now()->subDays(4)]);

        Artisan::call('jastip:auto-confirm-refunds');

        $this->assertSame(OrderStatus::Refunded, $order->fresh()->status);
    }

    public function test_pickup_reminder_sent_on_day_one_and_three_only(): void
    {
        Notification::fake();
        $day1 = Order::factory()->status(OrderStatus::ReadyForPickup)->create();
        Shipment::query()->forceCreate(['order_id' => $day1->id, 'method' => 'pickup', 'ready_for_pickup_at' => now()->subDay()->subHour()]);
        $day2 = Order::factory()->status(OrderStatus::ReadyForPickup)->create();
        Shipment::query()->forceCreate(['order_id' => $day2->id, 'method' => 'pickup', 'ready_for_pickup_at' => now()->subDays(2)->subHour()]);

        Artisan::call('jastip:pickup-reminders');

        Notification::assertSentTo($day1->buyer, PickupReminderNotification::class);
        Notification::assertNotSentTo($day2->buyer, PickupReminderNotification::class);
    }

    public function test_trip_finished_when_all_orders_terminal(): void
    {
        $done = Trip::factory()->status(TripStatus::Delivering)->create();
        Order::factory()->for($done)->status(OrderStatus::Completed)->create(['seller_id' => $done->seller_id]);
        $busy = Trip::factory()->status(TripStatus::Delivering)->create();
        Order::factory()->for($busy)->status(OrderStatus::Shipped)->create(['seller_id' => $busy->seller_id]);

        Artisan::call('jastip:finish-trips');

        $this->assertSame(TripStatus::Finished, $done->fresh()->status);
        $this->assertSame(TripStatus::Delivering, $busy->fresh()->status);
    }

    public function test_all_commands_scheduled(): void
    {
        $events = collect(app(Schedule::class)->events())->map->command->implode(' ');

        foreach (['auto-confirm-delivered', 'auto-complete', 'auto-confirm-refunds', 'pickup-reminders', 'finish-trips'] as $cmd) {
            $this->assertStringContainsString("jastip:{$cmd}", $events);
        }
    }
}
