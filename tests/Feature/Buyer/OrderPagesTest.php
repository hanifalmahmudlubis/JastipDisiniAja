<?php

namespace Tests\Feature\Buyer;

use App\Contracts\PaymentGateway;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function pendingOrder(?User $buyer = null): Order
    {
        $order = Order::factory()->for($buyer ?? User::factory()->create(), 'buyer')->create();
        app(PaymentGateway::class)->createPayment($order->load('seller.sellerProfile'));

        return $order;
    }

    public function test_list_shows_only_own_orders(): void
    {
        $buyer = User::factory()->create();
        $mine = $this->pendingOrder($buyer);
        $theirs = $this->pendingOrder();

        $this->actingAs($buyer)->get('/orders')->assertOk()->assertSee($mine->code)->assertDontSee($theirs->code);
    }

    public function test_other_buyers_order_is_not_found(): void
    {
        $order = $this->pendingOrder();

        $this->actingAs(User::factory()->create())->get("/orders/{$order->id}")->assertNotFound();
    }

    public function test_order_page_shows_transfer_instructions(): void
    {
        $order = $this->pendingOrder();
        $profile = $order->seller->sellerProfile;

        $this->actingAs($order->buyer)->get("/orders/{$order->id}")->assertOk()
            ->assertSee($order->code)
            ->assertSee($profile->bank_account_no)
            ->assertSee('Menunggu Pembayaran');
    }

    public function test_buyer_uploads_proof_and_order_waits_for_verification(): void
    {
        $order = $this->pendingOrder();

        $this->actingAs($order->buyer)->post("/orders/{$order->id}/payment-proof", [
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect("/orders/{$order->id}");

        $order->refresh();
        $this->assertSame(OrderStatus::WaitingVerification, $order->status);
        $payment = $order->payments()->sole();
        $this->assertSame(PaymentStatus::Waiting, $payment->status);
        $this->assertNotNull($payment->proof_uploaded_at);
        Storage::disk('local')->assertExists($payment->proof_path);
        $this->assertStringStartsWith("payment-proofs/{$order->id}/", $payment->proof_path);
    }

    public function test_cannot_upload_proof_in_wrong_status_or_for_other_order(): void
    {
        $order = $this->pendingOrder();
        $this->actingAs(User::factory()->create())
            ->post("/orders/{$order->id}/payment-proof", ['proof' => UploadedFile::fake()->image('x.jpg')])
            ->assertNotFound();

        $order->forceFill(['status' => OrderStatus::Paid])->save();
        $this->actingAs($order->buyer)
            ->post("/orders/{$order->id}/payment-proof", ['proof' => UploadedFile::fake()->image('x.jpg')])
            ->assertForbidden();
    }

    public function test_proof_too_large_or_wrong_type_rejected(): void
    {
        $order = $this->pendingOrder();

        $this->actingAs($order->buyer)->post("/orders/{$order->id}/payment-proof", [
            'proof' => UploadedFile::fake()->image('besar.jpg')->size(3000),
        ])->assertSessionHasErrors('proof');

        $this->actingAs($order->buyer)->post("/orders/{$order->id}/payment-proof", [
            'proof' => UploadedFile::fake()->create('x.exe', 10, 'application/octet-stream'),
        ])->assertSessionHasErrors('proof');
    }

    public function test_proof_file_only_visible_to_parties_and_admin(): void
    {
        $order = $this->pendingOrder();
        $this->actingAs($order->buyer)->post("/orders/{$order->id}/payment-proof", ['proof' => UploadedFile::fake()->image('b.jpg')]);
        $payment = $order->payments()->sole();
        $url = "/files/payments/{$payment->id}";

        $this->actingAs($order->buyer)->get($url)->assertOk();
        $this->actingAs($order->seller)->get($url)->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    }

    public function test_buyer_can_cancel_unpaid_order(): void
    {
        $order = $this->pendingOrder();

        $this->actingAs($order->buyer)->post("/orders/{$order->id}/cancel")->assertRedirect();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }
}
