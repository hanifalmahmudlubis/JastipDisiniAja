<?php

namespace Tests\Feature\Seller;

use App\Contracts\PaymentGateway;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\PaymentProofService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function waitingOrder(): Order
    {
        $order = Order::factory()->create();
        app(PaymentGateway::class)->createPayment($order->load('seller.sellerProfile'));
        app(PaymentProofService::class)->upload($order, $order->buyer, UploadedFile::fake()->image('bukti.jpg'));

        return $order->fresh();
    }

    public function test_seller_sees_incoming_orders_of_own_trips_only(): void
    {
        $mine = $this->waitingOrder();
        $other = $this->waitingOrder();

        $this->actingAs($mine->seller)->get('/seller/orders')->assertOk()
            ->assertSee($mine->code)->assertDontSee($other->code);
    }

    public function test_seller_accepts_payment(): void
    {
        $order = $this->waitingOrder();

        $this->actingAs($order->seller)->post("/seller/orders/{$order->id}/payment/accept")->assertRedirect();

        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $payment = $order->payments()->whereNotNull('proof_path')->sole();
        $this->assertSame(PaymentStatus::Accepted, $payment->status);
        $this->assertSame($order->seller_id, $payment->verified_by);
    }

    public function test_reject_requires_reason(): void
    {
        $order = $this->waitingOrder();

        $this->actingAs($order->seller)->post("/seller/orders/{$order->id}/payment/reject", ['reason' => ''])
            ->assertSessionHasErrors('reason');
        $this->assertSame(OrderStatus::WaitingVerification, $order->fresh()->status);
    }

    public function test_reject_returns_order_to_pending_with_reason_visible_to_buyer(): void
    {
        $order = $this->waitingOrder();

        $this->actingAs($order->seller)->post("/seller/orders/{$order->id}/payment/reject", ['reason' => 'Nominal tidak sesuai'])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertTrue($order->payment_due_at->isFuture());
        $this->actingAs($order->buyer)->get("/orders/{$order->id}")->assertSee('Nominal tidak sesuai');
    }

    public function test_other_seller_cannot_verify(): void
    {
        $order = $this->waitingOrder();

        $this->actingAs(User::factory()->seller()->create())
            ->post("/seller/orders/{$order->id}/payment/accept")->assertNotFound();
        $this->assertSame(OrderStatus::WaitingVerification, $order->fresh()->status);
    }

    public function test_invalid_transition_shows_error_flash(): void
    {
        $order = Order::factory()->create(); // pending_payment, tanpa bukti

        $this->actingAs($order->seller)->from("/seller/orders/{$order->id}")
            ->post("/seller/orders/{$order->id}/payment/accept")
            ->assertSessionHas('error');
        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
    }

    public function test_seller_dashboard_counts_orders_needing_verification(): void
    {
        $order = $this->waitingOrder();

        $this->actingAs($order->seller)->get('/seller')->assertOk()->assertSee('Perlu verifikasi bayar');
    }
}
