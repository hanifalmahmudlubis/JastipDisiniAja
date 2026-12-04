<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderStatusServiceTest extends TestCase
{
    use RefreshDatabase;

    private OrderStatusService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(OrderStatusService::class);
    }

    public function test_valid_transition_writes_one_history_row(): void
    {
        $order = Order::factory()->status(OrderStatus::WaitingVerification)->create();
        $seller = $order->seller;

        $this->service->transition($order, OrderStatus::Paid, $seller, 'Transfer masuk');

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $history = OrderStatusHistory::where('order_id', $order->id)->sole();
        $this->assertSame(OrderStatus::WaitingVerification, $history->from_status);
        $this->assertSame(OrderStatus::Paid, $history->to_status);
        $this->assertSame($seller->id, $history->actor_id);
        $this->assertSame('Transfer masuk', $history->note);
    }

    public function test_invalid_transition_is_rejected_without_history(): void
    {
        $order = Order::factory()->status(OrderStatus::PendingPayment)->create();

        try {
            $this->service->transition($order, OrderStatus::Shipped, $order->seller);
            $this->fail('Transisi tidak sah seharusnya ditolak.');
        } catch (InvalidOrderTransition $e) {
            $this->assertStringContainsString('Dikirim', $e->getMessage());
        }

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
        $this->assertSame(0, OrderStatusHistory::count());
    }

    public function test_buyer_cannot_verify_own_payment(): void
    {
        $order = Order::factory()->status(OrderStatus::WaitingVerification)->create();

        $this->expectException(InvalidOrderTransition::class);
        $this->service->transition($order, OrderStatus::Paid, $order->buyer);
    }

    public function test_stranger_cannot_transition(): void
    {
        $order = Order::factory()->status(OrderStatus::WaitingVerification)->create();

        $this->expectException(InvalidOrderTransition::class);
        $this->service->transition($order, OrderStatus::Paid, User::factory()->seller()->create());
    }

    public function test_system_may_cancel_unpaid_order(): void
    {
        $order = Order::factory()->status(OrderStatus::PendingPayment)->create();

        $this->service->transition($order, OrderStatus::Cancelled, null, 'Batas bayar lewat');

        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertNotNull($order->cancelled_at);
        $this->assertNull(OrderStatusHistory::sole()->actor_id);
    }

    public function test_cancel_releases_quota_of_active_items(): void
    {
        $order = Order::factory()->status(OrderStatus::PendingPayment)->create();
        $product = Product::factory()->for($order->trip)->quota(5, 3)->create();
        OrderItem::factory()->for($order)->create(['product_id' => $product->id, 'qty' => 2]);

        $this->service->transition($order, OrderStatus::Cancelled, $order->buyer);

        $this->assertSame(1, $product->fresh()->sold_count);
    }

    public function test_terminal_status_cannot_move(): void
    {
        $order = Order::factory()->status(OrderStatus::Completed)->create();

        $this->expectException(InvalidOrderTransition::class);
        $this->service->transition($order, OrderStatus::Disputed, $order->buyer);
    }

    public function test_dispute_resolution_for_buyer_goes_to_refund_requested_not_refunded(): void
    {
        $order = Order::factory()->status(OrderStatus::Disputed)->create();
        $admin = User::factory()->admin()->create();

        $this->assertFalse($this->service->canTransition($order, OrderStatus::Refunded, $admin));
        $this->service->transition($order, OrderStatus::RefundRequested, $admin);
        $this->assertSame(OrderStatus::RefundRequested, $order->fresh()->status);
    }

    public function test_delivered_and_completed_timestamps(): void
    {
        $order = Order::factory()->status(OrderStatus::Shipped)->create();

        $this->service->transition($order, OrderStatus::Delivered, $order->buyer);
        $this->service->transition($order, OrderStatus::Completed, null);

        $order->refresh();
        $this->assertNotNull($order->delivered_at);
        $this->assertNotNull($order->completed_at);
        $this->assertSame(2, $order->histories()->count());
    }

    public function test_allowed_transitions_for_actor(): void
    {
        $order = Order::factory()->status(OrderStatus::Purchased)->create();

        $allowed = $this->service->allowedTransitions($order, $order->seller);

        $this->assertContains(OrderStatus::Shipped, $allowed);
        $this->assertContains(OrderStatus::ReadyForPickup, $allowed);
        $this->assertNotContains(OrderStatus::Completed, $allowed);
    }
}
