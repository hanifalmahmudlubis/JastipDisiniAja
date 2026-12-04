<?php

namespace Tests\Feature\Integrations;

use App\Contracts\PaymentGateway;
use App\Contracts\ShippingProvider;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Exceptions\IntegrationNotConfiguredException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Trip;
use App\Models\User;
use App\Models\WebhookLog;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IntegrationTemplatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_drivers_without_key_throw_clear_configuration_error(): void
    {
        $order = Order::factory()->create();

        foreach (['midtrans', 'xendit'] as $driver) {
            config(['payment.driver' => $driver, "payment.{$driver}.server_key" => null, "payment.{$driver}.secret_key" => null]);
            try {
                app(PaymentGateway::class)->createPayment($order);
                $this->fail("{$driver} tanpa key seharusnya gagal");
            } catch (IntegrationNotConfiguredException $e) {
                $this->assertStringContainsString('belum dikonfigurasi', $e->getMessage());
            }
        }

        foreach (['rajaongkir', 'biteship'] as $driver) {
            config(['shipping.driver' => $driver, "shipping.{$driver}.api_key" => null]);
            try {
                app(ShippingProvider::class)->getRates('a', 'b', 500, ['jne']);
                $this->fail("{$driver} tanpa key seharusnya gagal");
            } catch (IntegrationNotConfiguredException $e) {
                $this->assertStringContainsString('belum dikonfigurasi', $e->getMessage());
            }
        }
    }

    public function test_checkout_with_unconfigured_api_driver_shows_error_not_broken_page(): void
    {
        config(['payment.driver' => 'midtrans', 'payment.midtrans.server_key' => null]);
        $trip = Trip::factory()->open()->withPickup()->create();
        $buyer = User::factory()->create();
        app(CartService::class)->add($buyer, Product::factory()->for($trip)->create(), 1);

        $this->actingAs($buyer)->post("/checkout/{$trip->id}", ['fulfillment_method' => 'pickup', 'pickup_point_id' => $trip->pickupPoints->first()->id])
            ->assertRedirect()
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'belum dikonfigurasi'));

        $this->assertSame(0, Order::count());
    }

    private function fakePayment(): Payment
    {
        config(['payment.drivers.fake' => FakePaymentGateway::class]);
        $order = Order::factory()->create();

        return Payment::query()->forceCreate([
            'order_id' => $order->id, 'type' => PaymentType::Payment, 'amount' => 100000,
            'status' => PaymentStatus::Waiting, 'provider' => 'fake', 'provider_ref' => 'INV-1',
        ]);
    }

    public function test_webhook_with_bad_signature_is_rejected_and_logged(): void
    {
        $payment = $this->fakePayment();

        $this->postJson('/webhooks/payment/fake', ['ref' => 'INV-1', 'event' => 'paid'], ['X-Signature' => 'evil'])->assertForbidden();

        $log = WebhookLog::sole();
        $this->assertFalse($log->signature_valid);
        $this->assertSame('payment', $log->source);
        $this->assertSame(PaymentStatus::Waiting, $payment->fresh()->status);
    }

    public function test_valid_webhook_processed_once(): void
    {
        $payment = $this->fakePayment();

        $this->postJson('/webhooks/payment/fake', ['ref' => 'INV-1', 'event' => 'paid'], ['X-Signature' => 'good'])->assertOk();
        $this->postJson('/webhooks/payment/fake', ['ref' => 'INV-1', 'event' => 'paid'], ['X-Signature' => 'good'])->assertOk()->assertJson(['status' => 'duplicate']);

        $this->assertSame(PaymentStatus::Accepted, $payment->fresh()->status);
        $this->assertSame(1, WebhookLog::whereNotNull('processed_at')->count());
    }

    public function test_unknown_provider_webhook_is_404(): void
    {
        $this->postJson('/webhooks/payment/tidak-ada', [])->assertNotFound();
        $this->postJson('/webhooks/shipping/tidak-ada', [])->assertNotFound();
    }

    public function test_admin_integrations_page_shows_status_without_keys(): void
    {
        config(['payment.midtrans.server_key' => 'SB-Mid-server-RAHASIA', 'payment.midtrans.client_key' => 'SB-Mid-client-RAHASIA']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/integrations')->assertOk()
            ->assertSee('manual')
            ->assertSee('Key terisi')
            ->assertSee('Belum dikonfigurasi')
            ->assertDontSee('SB-Mid-server-RAHASIA');

        $this->actingAs(User::factory()->create())->get('/admin/integrations')->assertForbidden();
    }
}
