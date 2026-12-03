<?php

namespace Tests\Unit\Enums;

use App\Enums\OrderStatus;
use PHPUnit\Framework\TestCase;

class OrderStatusTest extends TestCase
{
    public function test_pending_payment_label_and_color_follow_design(): void
    {
        $this->assertSame('Menunggu Pembayaran', OrderStatus::PendingPayment->label());
        $this->assertSame('warning', OrderStatus::PendingPayment->color());
    }

    public function test_refunded_is_neutral_and_disputed_is_danger(): void
    {
        $this->assertSame('neutral', OrderStatus::Refunded->color());
        $this->assertSame('danger', OrderStatus::Disputed->color());
    }

    public function test_terminal_statuses(): void
    {
        $this->assertTrue(OrderStatus::Completed->isTerminal());
        $this->assertTrue(OrderStatus::Refunded->isTerminal());
        $this->assertTrue(OrderStatus::Cancelled->isTerminal());
        $this->assertFalse(OrderStatus::Paid->isTerminal());
    }

    public function test_next_actor(): void
    {
        $this->assertSame('buyer', OrderStatus::PendingPayment->nextActor());
        $this->assertSame('seller', OrderStatus::WaitingVerification->nextActor());
        $this->assertSame('admin', OrderStatus::Disputed->nextActor());
        $this->assertNull(OrderStatus::Completed->nextActor());
    }

    public function test_backed_values_match_prd(): void
    {
        $this->assertSame([
            'pending_payment', 'waiting_verification', 'paid', 'purchased', 'price_adjustment',
            'ready_for_pickup', 'shipped', 'delivered', 'completed', 'disputed',
            'refund_requested', 'refunded', 'cancelled',
        ], array_column(OrderStatus::cases(), 'value'));
    }
}
