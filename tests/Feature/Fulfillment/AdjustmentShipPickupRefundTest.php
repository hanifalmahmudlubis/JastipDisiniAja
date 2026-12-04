<?php

namespace Tests\Feature\Fulfillment;

use App\Enums\FulfillmentMethod;
use App\Enums\ItemStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Order;
use App\Models\User;
use App\Services\FulfillmentService;
use App\Services\PurchaseService;
use Illuminate\Http\UploadedFile;

class AdjustmentShipPickupRefundTest extends FulfillmentTestCase
{
    private function purchased(array $prices, ?int $shipping = null, FulfillmentMethod $method = FulfillmentMethod::Pickup): Order
    {
        $order = $this->orderWithItems(OrderStatus::Paid, $method);
        $items = $order->items->values();
        app(PurchaseService::class)->recordPurchase($order, $order->seller, [$items[0]->id => $prices[0], $items[1]->id => $prices[1]], $shipping, [UploadedFile::fake()->image('s.jpg')]);

        return $order->fresh(['items', 'buyer', 'seller']);
    }

    // ---- Tagihan tambahan (Task 2) ----

    public function test_buyer_pays_adjustment_and_seller_verifies(): void
    {
        $order = $this->purchased([110000, 50000]);

        $this->actingAs($order->buyer)->post("/orders/{$order->id}/adjustment/pay", ['proof' => UploadedFile::fake()->image('tf.jpg')])->assertRedirect();
        $this->actingAs($order->seller)->post("/seller/orders/{$order->id}/adjustment/verify")->assertRedirect();

        $this->assertSame(OrderStatus::Purchased, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Accepted, $order->payments()->where('type', PaymentType::Adjustment)->sole()->status);
    }

    public function test_buyer_rejects_one_more_expensive_item(): void
    {
        $order = $this->purchased([110000, 60000]); // A +20.000, B +10.000 → tagihan 30.000
        $itemB = $order->items->firstWhere('product_name_snapshot', 'Kue B');
        $productB = $itemB->product;

        $this->actingAs($order->buyer)->post("/orders/{$order->id}/adjustment/reject-items", ['item_ids' => [$itemB->id]])->assertRedirect();

        $order->refresh();
        $this->assertSame(ItemStatus::Rejected, $itemB->fresh()->status);
        $this->assertSame(0, $productB->fresh()->sold_count);
        $this->assertSame(55000, $order->payments()->where('type', PaymentType::Refund)->sole()->amount); // 50.000 + 5.000
        $this->assertSame(20000, $order->payments()->where('type', PaymentType::Adjustment)->where('status', PaymentStatus::Waiting)->sole()->amount);
        $this->assertSame(OrderStatus::PriceAdjustment, $order->status);
        $this->assertSame(240000, $order->grand_total); // 200.000 + 20.000 fee + 20.000 selisih
    }

    public function test_cannot_reject_item_whose_price_did_not_rise(): void
    {
        $order = $this->purchased([110000, 50000]);
        $itemB = $order->items->firstWhere('product_name_snapshot', 'Kue B');

        $this->actingAs($order->buyer)->post("/orders/{$order->id}/adjustment/reject-items", ['item_ids' => [$itemB->id]])->assertSessionHas('error');
    }

    public function test_buyer_rejects_all_goes_to_refund_requested(): void
    {
        $order = $this->purchased([110000, 60000]);

        $this->actingAs($order->buyer)->post("/orders/{$order->id}/adjustment/reject-all")->assertRedirect();

        $this->assertSame(OrderStatus::RefundRequested, $order->fresh()->status);
    }

    // ---- Kirim & ambil (Task 3) ----

    public function test_seller_ships_delivery_order_then_buyer_confirms(): void
    {
        $order = $this->purchased([100000, 50000], 0, FulfillmentMethod::Delivery);
        $this->assertSame(OrderStatus::Purchased, $order->status);

        $this->actingAs($order->seller)->post("/seller/orders/{$order->id}/ship", ['courier' => 'JNE', 'tracking_no' => 'JNE123456'])->assertRedirect();
        $order->refresh();
        $this->assertSame(OrderStatus::Shipped, $order->status);
        $this->assertSame('JNE123456', $order->shipment->tracking_no);

        $this->actingAs($order->buyer)->post("/orders/{$order->id}/received")->assertRedirect();
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
    }

    public function test_cannot_ship_before_refund_of_difference_is_settled(): void
    {
        $order = $this->purchased([100000, 40000], 0, FulfillmentMethod::Delivery); // lebih murah → refund 10.000 wajib

        $this->actingAs($order->seller)->post("/seller/orders/{$order->id}/ship", ['courier' => 'JNE', 'tracking_no' => 'X1'])->assertSessionHas('error');
        $this->assertSame(OrderStatus::Purchased, $order->fresh()->status);
    }

    public function test_cannot_ship_from_paid(): void
    {
        $order = $this->orderWithItems(OrderStatus::Paid, FulfillmentMethod::Delivery);

        $this->actingAs($order->seller)->post("/seller/orders/{$order->id}/ship", ['courier' => 'JNE', 'tracking_no' => 'X1'])->assertSessionHas('error');
        $this->assertSame(0, $order->histories()->count());
    }

    public function test_pickup_code_flow_with_lockout_after_five_wrong_attempts(): void
    {
        $order = $this->purchased([100000, 50000]);
        $this->actingAs($order->seller)->post("/seller/orders/{$order->id}/ready-for-pickup", ['pickup_schedule' => 'Sabtu 10.00–15.00'])->assertRedirect();
        $order->refresh();
        $this->assertSame(OrderStatus::ReadyForPickup, $order->status);

        $code = app(FulfillmentService::class)->pickupCodeFor($order);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertNotSame($code, $order->shipment->pickup_code_hash);
        $this->actingAs($order->buyer)->get("/orders/{$order->id}")->assertSee($code);
        $this->actingAs($order->seller)->get("/seller/orders/{$order->id}")->assertDontSee($code);

        $wrong = $code === '000000' ? '111111' : '000000';
        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($order->seller)->post("/seller/orders/{$order->id}/pickup/verify", ['code' => $wrong]);
        }
        $this->actingAs($order->seller)->post("/seller/orders/{$order->id}/pickup/verify", ['code' => $code])->assertSessionHas('error');

        $order->refresh();
        $this->assertSame(OrderStatus::ReadyForPickup, $order->status);
        $this->assertNotNull($order->shipment->pickup_locked_at);
    }

    public function test_correct_pickup_code_delivers(): void
    {
        $order = $this->purchased([100000, 50000]);
        app(FulfillmentService::class)->readyForPickup($order, $order->seller, 'Besok sore');
        $code = app(FulfillmentService::class)->pickupCodeFor($order->fresh());

        $this->actingAs($order->seller)->post("/seller/orders/{$order->id}/pickup/verify", ['code' => $code])->assertRedirect();

        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
    }

    // ---- Refund (Task 4) ----

    public function test_refund_flow_seller_uploads_proof_buyer_confirms(): void
    {
        $order = $this->purchased([110000, 60000]);
        app(PurchaseService::class)->rejectAll($order, $order->buyer);

        $this->actingAs($order->seller)->post("/seller/orders/{$order->id}/refund-proof", ['proof' => UploadedFile::fake()->image('refund.jpg')])->assertRedirect();
        $refund = $order->payments()->where('type', PaymentType::Refund)->latest('id')->first();
        $this->assertSame(275000, $refund->amount);
        $this->assertNotNull($refund->proof_path);

        $this->actingAs($order->buyer)->post("/orders/{$order->id}/refund/confirm")->assertRedirect();
        $this->assertSame(OrderStatus::Refunded, $order->fresh()->status);
    }

    public function test_buyer_disputes_refund(): void
    {
        $order = $this->purchased([110000, 60000]);
        app(PurchaseService::class)->rejectAll($order, $order->buyer);
        $this->actingAs($order->seller)->post("/seller/orders/{$order->id}/refund-proof", ['proof' => UploadedFile::fake()->image('refund.jpg')]);

        $this->actingAs($order->buyer)->post("/orders/{$order->id}/refund/dispute", ['reason' => 'Dana belum masuk ke rekening'])->assertRedirect();

        $order->refresh();
        $this->assertSame(OrderStatus::Disputed, $order->status);
        $this->assertNotNull($order->dispute);
    }

    public function test_other_buyer_cannot_act_on_order(): void
    {
        $order = $this->purchased([110000, 60000]);

        $this->actingAs(User::factory()->create())->post("/orders/{$order->id}/adjustment/reject-all")->assertNotFound();
        $this->assertSame(OrderStatus::PriceAdjustment, $order->fresh()->status);
    }
}
