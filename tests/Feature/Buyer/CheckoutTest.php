<?php

namespace Tests\Feature\Buyer;

use App\Contracts\PaymentGateway;
use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\TripStatus;
use App\Exceptions\DomainRuleException;
use App\Models\Address;
use App\Models\Order;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\Trip;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OrderCodeGenerator;
use App\Services\Payment\ManualPaymentGateway;
use App\Services\Payment\PaymentResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function tripWithProduct(int $quota = 10): array
    {
        $trip = Trip::factory()->open()->withPickup()->create();
        $product = Product::factory()->for($trip)->quota($quota)->create(['estimated_price' => 85000, 'jastip_fee' => 10000, 'weight_gram' => 500]);

        return [$trip, $product];
    }

    public function test_pickup_checkout_creates_order_with_totals_code_history_and_payment(): void
    {
        [$trip, $product] = $this->tripWithProduct();
        $buyer = User::factory()->create();
        app(CartService::class)->add($buyer, $product, 2);
        $point = $trip->pickupPoints->first();

        $this->actingAs($buyer)->post("/checkout/{$trip->id}", [
            'fulfillment_method' => 'pickup',
            'pickup_point_id' => $point->id,
            'note' => 'Tolong pilih yang expired paling lama',
        ])->assertRedirect();

        $order = Order::sole();
        $this->assertMatchesRegularExpression('/^JT-\d{8}-\d{4}$/', $order->code);
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame(FulfillmentMethod::Pickup, $order->fulfillment_method);
        $this->assertSame(170000, $order->subtotal_estimated);
        $this->assertSame(20000, $order->fee_total);
        $this->assertSame(190000, $order->grand_total);
        $this->assertSame($trip->seller_id, $order->seller_id);
        $this->assertNotNull($order->payment_due_at);
        $this->assertSame(2, $product->fresh()->sold_count);
        $this->assertSame(1, $order->histories()->count());
        $this->assertSame(0, $buyer->cartItems()->count());

        $payment = $order->payments()->sole();
        $this->assertSame(PaymentType::Payment, $payment->type);
        $this->assertSame(PaymentStatus::Waiting, $payment->status);
        $this->assertSame(190000, $payment->amount);
        $this->assertSame('manual', $payment->provider);
    }

    public function test_delivery_checkout_copies_address_snapshot(): void
    {
        [$trip, $product] = $this->tripWithProduct();
        $buyer = User::factory()->create();
        $address = Address::factory()->for($buyer)->create(['full_address' => 'Jl. Gatot Subroto 5']);
        app(CartService::class)->add($buyer, $product, 1);

        $this->actingAs($buyer)->post("/checkout/{$trip->id}", ['fulfillment_method' => 'delivery', 'address_id' => $address->id])->assertRedirect();

        $order = Order::sole();
        $this->assertSame('Jl. Gatot Subroto 5', $order->address_snapshot['full_address']);
        $address->update(['full_address' => 'Alamat baru']);
        $this->assertSame('Jl. Gatot Subroto 5', $order->fresh()->address_snapshot['full_address']);
    }

    public function test_cannot_use_someone_elses_address(): void
    {
        [$trip, $product] = $this->tripWithProduct();
        $buyer = User::factory()->create();
        app(CartService::class)->add($buyer, $product, 1);

        $this->actingAs($buyer)->post("/checkout/{$trip->id}", [
            'fulfillment_method' => 'delivery',
            'address_id' => Address::factory()->create()->id,
        ])->assertSessionHasErrors('address_id');

        $this->assertSame(0, Order::count());
    }

    public function test_pickup_point_must_belong_to_trip(): void
    {
        [$trip, $product] = $this->tripWithProduct();
        $buyer = User::factory()->create();
        app(CartService::class)->add($buyer, $product, 1);

        $this->actingAs($buyer)->post("/checkout/{$trip->id}", [
            'fulfillment_method' => 'pickup',
            'pickup_point_id' => PickupPoint::factory()->create()->id,
        ])->assertSessionHasErrors('pickup_point_id');
    }

    public function test_last_quota_only_goes_to_first_buyer(): void
    {
        [$trip, $product] = $this->tripWithProduct(quota: 1);
        $first = User::factory()->create();
        $second = User::factory()->create();
        app(CartService::class)->add($first, $product, 1);
        app(CartService::class)->add($second, $product, 1);
        $service = app(CheckoutService::class);
        $point = $trip->pickupPoints->first();

        $service->checkout($first, $trip, FulfillmentMethod::Pickup, $point, null, null);

        try {
            $service->checkout($second, $trip->fresh(), FulfillmentMethod::Pickup, $point, null, null);
            $this->fail('Pembeli kedua seharusnya ditolak karena kuota habis.');
        } catch (DomainRuleException $e) {
            $this->assertStringContainsString('habis', $e->getMessage());
        }

        $this->assertSame(1, Order::count());
        $this->assertSame(1, $product->fresh()->sold_count);
        $this->assertSame(1, $second->cartItems()->count());
    }

    public function test_trip_quota_orders_is_enforced(): void
    {
        [$trip, $product] = $this->tripWithProduct();
        $trip->forceFill(['quota_orders' => 1])->save();
        Order::factory()->for($trip)->create(['seller_id' => $trip->seller_id]);
        $buyer = User::factory()->create();
        app(CartService::class)->add($buyer, $product, 1);

        $this->actingAs($buyer)->post("/checkout/{$trip->id}", ['fulfillment_method' => 'pickup', 'pickup_point_id' => $trip->pickupPoints->first()->id])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'penuh'));
    }

    public function test_closed_trip_checkout_is_refused_and_cart_kept(): void
    {
        [$trip, $product] = $this->tripWithProduct();
        $buyer = User::factory()->create();
        app(CartService::class)->add($buyer, $product, 1);
        $trip->forceFill(['status' => TripStatus::Closed])->save();

        $this->actingAs($buyer)->post("/checkout/{$trip->id}", ['fulfillment_method' => 'pickup', 'pickup_point_id' => $trip->pickupPoints->first()->id])
            ->assertSessionHas('error');

        $this->assertSame(0, Order::count());
        $this->assertSame(1, $buyer->cartItems()->count());
    }

    public function test_seller_cannot_checkout_own_trip(): void
    {
        [$trip] = $this->tripWithProduct();

        $this->actingAs($trip->seller)->get("/checkout/{$trip->id}")->assertForbidden();
    }

    public function test_empty_cart_redirects_back_to_trip(): void
    {
        [$trip] = $this->tripWithProduct();

        $this->actingAs(User::factory()->create())->get("/checkout/{$trip->id}")->assertRedirect(route('trips.show', $trip));
    }

    public function test_checkout_page_shows_summary(): void
    {
        [$trip, $product] = $this->tripWithProduct();
        $buyer = User::factory()->create();
        app(CartService::class)->add($buyer, $product, 1);

        $this->actingAs($buyer)->get("/checkout/{$trip->id}")->assertOk()
            ->assertSee('Cara menerima barang')->assertSee('Rp95.000');
    }

    public function test_payment_failure_rolls_back_order_and_keeps_cart(): void
    {
        [$trip, $product] = $this->tripWithProduct();
        $buyer = User::factory()->create();
        app(CartService::class)->add($buyer, $product, 1);

        $this->app->bind(PaymentGateway::class, fn () => new class extends ManualPaymentGateway
        {
            public function createPayment(Order $order): PaymentResult
            {
                throw new DomainRuleException('Gateway sedang gangguan.');
            }
        });

        $this->actingAs($buyer)->post("/checkout/{$trip->id}", [
            'fulfillment_method' => 'pickup',
            'pickup_point_id' => $trip->pickupPoints->first()->id,
        ])->assertSessionHas('error');

        $this->assertSame(0, Order::count());
        $this->assertSame(0, $product->fresh()->sold_count);
        $this->assertSame(1, $buyer->cartItems()->count());
    }

    public function test_first_order_code_of_the_day_starts_at_one(): void
    {
        $this->assertStringEndsWith('-0001', app(OrderCodeGenerator::class)->next());
    }

    public function test_order_codes_are_sequential_per_day(): void
    {
        $generator = app(OrderCodeGenerator::class);
        $a = $generator->next();
        $b = $generator->next();

        $this->assertSame((int) substr($a, -4) + 1, (int) substr($b, -4));
    }
}
