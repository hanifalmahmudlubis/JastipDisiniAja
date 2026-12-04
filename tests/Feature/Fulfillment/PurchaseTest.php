<?php

namespace Tests\Feature\Fulfillment;

use App\Contracts\ShippingProvider;
use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Order;
use App\Models\User;
use App\Services\Shipping\ManualShippingProvider;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PurchaseTest extends FulfillmentTestCase
{
    private function purchase(Order $order, array $prices, ?int $shipping = null, ?User $as = null)
    {
        $items = $order->items->values();

        return $this->actingAs($as ?? $order->seller)->post("/seller/orders/{$order->id}/purchase", [
            'actual_prices' => [$items[0]->id => $prices[0], $items[1]->id => $prices[1]],
            'shipping_cost' => $shipping,
            'receipts' => [UploadedFile::fake()->image('struk.jpg')],
        ]);
    }

    public function test_more_expensive_goes_to_price_adjustment_with_adjustment_bill(): void
    {
        $order = $this->orderWithItems();

        $this->purchase($order, [110000, 50000])->assertRedirect();

        $order->refresh();
        $this->assertSame(OrderStatus::PriceAdjustment, $order->status);
        $bill = $order->payments()->where('type', PaymentType::Adjustment)->sole();
        $this->assertSame(20000, $bill->amount); // (110.000 − 100.000) × 2
        $this->assertSame(PaymentStatus::Waiting, $bill->status);
        $this->assertSame(20000, $order->adjustment_total);
        $this->assertSame(295000, $order->grand_total);
    }

    public function test_cheaper_stays_purchased_with_refund_due(): void
    {
        $order = $this->orderWithItems();

        $this->purchase($order, [100000, 40000])->assertRedirect();

        $order->refresh();
        $this->assertSame(OrderStatus::Purchased, $order->status);
        $this->assertSame(10000, $order->payments()->where('type', PaymentType::Refund)->sole()->amount);
        $this->assertSame(-10000, $order->adjustment_total);
        $this->assertSame(265000, $order->grand_total);
    }

    public function test_same_price_goes_straight_to_purchased(): void
    {
        $order = $this->orderWithItems();

        $this->purchase($order, [100000, 50000])->assertRedirect();

        $this->assertSame(OrderStatus::Purchased, $order->fresh()->status);
        $this->assertSame(0, $order->payments()->whereIn('type', [PaymentType::Adjustment, PaymentType::Refund])->count());
    }

    public function test_delivery_shipping_cost_is_billed_as_adjustment(): void
    {
        $order = $this->orderWithItems(OrderStatus::Paid, FulfillmentMethod::Delivery);

        $this->purchase($order, [100000, 50000], null)->assertSessionHasErrors('shipping_cost');
        $this->purchase($order, [100000, 50000], 18000)->assertRedirect();

        $order->refresh();
        $this->assertSame(OrderStatus::PriceAdjustment, $order->status);
        $this->assertSame(18000, $order->shipping_cost);
        $this->assertSame(18000, $order->payments()->where('type', PaymentType::Adjustment)->sole()->amount);
    }

    public function test_receipt_is_stored_privately(): void
    {
        $order = $this->orderWithItems();

        $this->purchase($order, [100000, 50000]);

        $path = $order->items()->first()->receipt_photo_path;
        $this->assertNotNull($path);
        Storage::disk('local')->assertExists($path);
        $this->actingAs($order->buyer)->get("/files/orders/{$order->id}/receipts/0")->assertOk();
        $this->actingAs(User::factory()->create())->get("/files/orders/{$order->id}/receipts/0")->assertForbidden();
    }

    public function test_only_from_paid_and_only_own_order(): void
    {
        $order = $this->orderWithItems(OrderStatus::WaitingVerification);
        $this->purchase($order, [100000, 50000])->assertSessionHas('error');

        $paid = $this->orderWithItems();
        $this->purchase($paid, [100000, 50000], null, User::factory()->seller()->create())->assertNotFound();
    }

    public function test_shipping_driver_is_bound_from_config(): void
    {
        config(['shipping.driver' => 'manual']);

        $this->assertInstanceOf(ManualShippingProvider::class, app(ShippingProvider::class));
        $this->assertSame([], app(ShippingProvider::class)->getRates('x', 'y', 500, ['jne']));
    }
}
