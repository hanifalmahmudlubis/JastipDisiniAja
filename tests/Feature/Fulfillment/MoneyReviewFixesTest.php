<?php

namespace Tests\Feature\Fulfillment;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Exceptions\DomainRuleException;
use App\Models\Order;
use App\Services\PurchaseService;
use App\Services\RefundService;
use Illuminate\Http\UploadedFile;

class MoneyReviewFixesTest extends FulfillmentTestCase
{
    private function purchased(array $prices, ?int $shipping = null): Order
    {
        $order = $this->orderWithItems();
        $items = $order->items->values();
        app(PurchaseService::class)->recordPurchase($order, $order->seller, [$items[0]->id => $prices[0], $items[1]->id => $prices[1]], $shipping, [UploadedFile::fake()->image('s.jpg')]);

        return $order->fresh(['items', 'buyer', 'seller']);
    }

    public function test_duplicate_item_ids_do_not_double_refund_or_quota(): void
    {
        $order = $this->purchased([110000, 60000]);
        $itemB = $order->items->firstWhere('product_name_snapshot', 'Kue B');
        $productB = $itemB->product;

        $this->actingAs($order->buyer)->post("/orders/{$order->id}/adjustment/reject-items", ['item_ids' => [$itemB->id, $itemB->id]])
            ->assertSessionHasErrors('item_ids.0');

        $this->assertSame(1, $productB->fresh()->sold_count);
        $this->assertSame(0, $order->payments()->where('type', PaymentType::Refund)->count());
    }

    public function test_rejecting_same_item_twice_is_refused(): void
    {
        $order = $this->purchased([110000, 60000]);
        $itemB = $order->items->firstWhere('product_name_snapshot', 'Kue B');
        $service = app(PurchaseService::class);

        $service->rejectItems($order, $order->buyer, [$itemB->id]);
        $this->expectException(DomainRuleException::class);
        $service->rejectItems($order->fresh(), $order->buyer, [$itemB->id]);
    }

    public function test_partial_then_full_reject_refunds_full_received_amount(): void
    {
        $order = $this->purchased([110000, 60000]);
        $service = app(PurchaseService::class);
        $service->rejectItems($order, $order->buyer, [$order->items->firstWhere('product_name_snapshot', 'Kue B')->id]);
        $service->rejectAll($order->fresh(), $order->buyer);

        app(RefundService::class)->uploadProof($order->fresh(), $order->seller, UploadedFile::fake()->image('r.jpg'));

        $open = $order->payments()->where('type', PaymentType::Refund)->where('status', PaymentStatus::Waiting)->get();
        $this->assertCount(1, $open);
        $this->assertSame(275000, $open->first()->amount); // seluruh dana yang sudah diterima penjual
        $this->assertNotNull($open->first()->proof_path);
    }

    public function test_negative_remaining_difference_is_refunded(): void
    {
        // A naik +20.000 (×2 → +40.000 total? A qty 2: (120.000−100.000)×2 = +40.000), B turun −30.000, tanpa ongkir.
        $order = $this->purchased([120000, 20000]); // delta = 40.000 − 30.000 = +10.000 → tagihan
        $itemA = $order->items->firstWhere('product_name_snapshot', 'Kaos A');

        app(PurchaseService::class)->rejectItems($order, $order->buyer, [$itemA->id]);

        // Sisa hanya B yang turun 30.000 → pembeli harus menerima: nilai A (2×110.000=220.000) + kelebihan 30.000
        $refunds = (int) $order->payments()->where('type', PaymentType::Refund)->sum('amount');
        $this->assertSame(250000, $refunds);
        $this->assertSame(OrderStatus::Purchased, $order->fresh()->status);
    }

    public function test_cannot_reject_after_adjustment_proof_uploaded(): void
    {
        $order = $this->purchased([110000, 60000]);
        app(PurchaseService::class)->payAdjustment($order, $order->buyer, UploadedFile::fake()->image('tf.jpg'));

        $this->actingAs($order->buyer)->post("/orders/{$order->id}/adjustment/reject-all")->assertSessionHas('error');
        $this->assertSame(OrderStatus::PriceAdjustment, $order->fresh()->status);
    }
}
