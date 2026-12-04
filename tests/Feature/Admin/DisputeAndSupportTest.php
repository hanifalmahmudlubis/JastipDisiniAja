<?php

namespace Tests\Feature\Admin;

use App\Enums\ConversationStatus;
use App\Enums\DisputeDecision;
use App\Enums\DisputeStatus;
use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\BannedWord;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ChatService;
use App\Services\RefundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisputeAndSupportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    /** Pesanan dikirim (sudah dibayar 275.000) lalu pembeli membuka sengketa. */
    private function disputed(OrderStatus $from = OrderStatus::Shipped): Dispute
    {
        $order = Order::factory()->status($from)->create(['grand_total' => 275000]);
        Payment::query()->forceCreate(['order_id' => $order->id, 'type' => PaymentType::Payment, 'amount' => 275000, 'status' => PaymentStatus::Accepted, 'provider' => 'manual']);

        return app(RefundService::class)->openDispute($order, $order->buyer, 'not_received', 'Barang belum sampai sudah 2 minggu');
    }

    public function test_admin_sees_dispute_with_order_details(): void
    {
        $dispute = $this->disputed();

        $this->actingAs($this->admin)->get('/admin/disputes')->assertOk()->assertSee($dispute->order->code);
        $this->get("/admin/disputes/{$dispute->id}")->assertOk()->assertSee('Barang belum sampai')->assertSee('Buka chat sengketa');

        $this->post("/admin/disputes/{$dispute->id}/review");
        $this->assertSame(DisputeStatus::Reviewing, $dispute->fresh()->status);
    }

    public function test_decide_for_seller_completes_order(): void
    {
        $dispute = $this->disputed();

        $this->actingAs($this->admin)->post("/admin/disputes/{$dispute->id}/decide", ['outcome' => 'complete', 'note' => 'Resi menunjukkan sudah diterima'])
            ->assertRedirect('/admin/disputes');

        $dispute->refresh();
        $this->assertSame(OrderStatus::Completed, $dispute->order->status);
        $this->assertSame(DisputeStatus::Decided, $dispute->status);
        $this->assertSame(DisputeDecision::Seller, $dispute->decision);
        $this->assertDatabaseHas('audit_logs', ['action' => 'dispute.decided', 'target_id' => $dispute->id]);

        // Keputusan diumumkan di chat sengketa.
        $conversation = Conversation::query()->where('order_id', $dispute->order_id)->where('type', 'dispute')->sole();
        $this->assertStringContainsString('Keputusan admin', $conversation->messages()->latest('id')->value('body'));
    }

    public function test_decide_refund_creates_refund_bill_for_seller(): void
    {
        $dispute = $this->disputed();

        $this->actingAs($this->admin)->post("/admin/disputes/{$dispute->id}/decide", ['outcome' => 'refund', 'refund_amount' => 300000, 'note' => 'Barang tidak pernah dikirim'])
            ->assertSessionHas('error');
        $this->assertSame(OrderStatus::Disputed, $dispute->order->fresh()->status);

        $this->post("/admin/disputes/{$dispute->id}/decide", ['outcome' => 'refund', 'note' => 'Barang tidak pernah dikirim'])->assertSessionHasErrors('refund_amount');

        $this->post("/admin/disputes/{$dispute->id}/decide", ['outcome' => 'refund', 'refund_amount' => 200000, 'note' => 'Barang tidak pernah dikirim'])
            ->assertRedirect('/admin/disputes');

        $order = $dispute->order->fresh();
        $this->assertSame(OrderStatus::RefundRequested, $order->status);
        $refund = $order->payments()->where('type', PaymentType::Refund)->sole();
        $this->assertSame(200000, $refund->amount);
        $this->assertSame(PaymentStatus::Waiting, $refund->status);
        $this->assertSame(200000, $dispute->fresh()->refund_amount);
    }

    public function test_refund_confirmed_requires_seller_proof(): void
    {
        $order = Order::factory()->status(OrderStatus::RefundRequested)->create();
        Payment::query()->forceCreate(['order_id' => $order->id, 'type' => PaymentType::Payment, 'amount' => 275000, 'status' => PaymentStatus::Accepted, 'provider' => 'manual']);
        $refund = Payment::query()->forceCreate(['order_id' => $order->id, 'type' => PaymentType::Refund, 'amount' => 275000, 'status' => PaymentStatus::Waiting, 'provider' => 'manual', 'proof_path' => 'refund-proofs/x.jpg', 'proof_uploaded_at' => now()]);
        $dispute = app(RefundService::class)->dispute($order, $order->buyer, 'Dana belum masuk ke rekening saya');

        $this->actingAs($this->admin)->post("/admin/disputes/{$dispute->id}/decide", ['outcome' => 'refund_confirmed', 'note' => 'Mutasi bank penjual valid'])
            ->assertRedirect('/admin/disputes');

        $this->assertSame(OrderStatus::Refunded, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Accepted, $refund->fresh()->status);
        // Riwayat tidak melompat langsung dari disputed ke refunded.
        $this->assertSame(['refund_requested', 'refunded'], $order->histories()->reorder('id', 'desc')->limit(2)->pluck('to_status')->map->value->reverse()->values()->all());
    }

    public function test_refund_confirmed_without_proof_is_refused(): void
    {
        $dispute = $this->disputed();

        $this->actingAs($this->admin)->post("/admin/disputes/{$dispute->id}/decide", ['outcome' => 'refund_confirmed', 'note' => 'Coba sahkan refund'])
            ->assertSessionHas('error');
        $this->assertSame(OrderStatus::Disputed, $dispute->order->fresh()->status);
    }

    public function test_decided_dispute_cannot_be_decided_again_and_non_admin_forbidden(): void
    {
        $dispute = $this->disputed();
        $this->actingAs($dispute->order->buyer)->post("/admin/disputes/{$dispute->id}/decide", ['outcome' => 'refund', 'refund_amount' => 1000, 'note' => 'Saya putuskan sendiri'])->assertForbidden();

        $this->actingAs($this->admin)->post("/admin/disputes/{$dispute->id}/decide", ['outcome' => 'complete', 'note' => 'Barang sudah diterima'])->assertRedirect();
        $this->post("/admin/disputes/{$dispute->id}/decide", ['outcome' => 'complete', 'note' => 'Barang sudah diterima'])->assertSessionHas('error');
    }

    public function test_admin_resets_locked_pickup_code(): void
    {
        $order = Order::factory()->status(OrderStatus::ReadyForPickup)->create(['fulfillment_method' => FulfillmentMethod::Pickup]);
        $shipment = Shipment::query()->forceCreate([
            'order_id' => $order->id, 'method' => 'pickup', 'pickup_code_hash' => 'x', 'pickup_code_nonce' => 'y',
            'pickup_code_attempts' => 5, 'pickup_locked_at' => now(), 'ready_for_pickup_at' => now(),
        ]);

        $this->actingAs($this->admin)->get("/admin/orders/{$order->id}")->assertOk()->assertSee('Terkunci');
        $this->post("/admin/orders/{$order->id}/pickup-reset", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post("/admin/orders/{$order->id}/pickup-reset", ['reason' => 'Pembeli salah ketik, sudah dicek via chat'])->assertSessionHas('success');

        $shipment->refresh();
        $this->assertSame(0, $shipment->pickup_code_attempts);
        $this->assertNull($shipment->pickup_locked_at);
        $this->assertNotSame('y', $shipment->pickup_code_nonce);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.pickup_code_reset', 'target_id' => $order->id]);
    }

    public function test_pickup_reset_only_for_ready_orders(): void
    {
        $order = Order::factory()->status(OrderStatus::Paid)->create();

        $this->actingAs($this->admin)->post("/admin/orders/{$order->id}/pickup-reset", ['reason' => 'Coba reset'])->assertNotFound();
    }

    public function test_support_inbox_close_and_auto_reopen(): void
    {
        $user = User::factory()->create();
        $chat = app(ChatService::class);
        $conversation = $chat->startSupport($user, 'Tidak bisa upload bukti');
        $chat->send($conversation, $user, 'Halo admin, upload gagal terus');

        $this->actingAs($this->admin)->get('/admin/support')->assertOk()->assertSee('Tidak bisa upload bukti');
        $this->post("/admin/support/{$conversation->id}/close")->assertSessionHas('success');
        $this->assertSame(ConversationStatus::Closed, $conversation->fresh()->status);
        $this->get('/admin/support?status=closed')->assertSee('Tidak bisa upload bukti');

        $chat->send($conversation->fresh(), $user, 'Masih gagal');
        $this->assertSame(ConversationStatus::Open, $conversation->fresh()->status);
    }

    public function test_support_actions_reject_other_conversation_types(): void
    {
        $conversation = app(ChatService::class)->startBuyerSeller(User::factory()->create(), User::factory()->seller()->create());

        $this->actingAs($this->admin)->post("/admin/support/{$conversation->id}/close")->assertNotFound();
    }

    public function test_master_data_categories_and_banned_words(): void
    {
        $this->actingAs($this->admin)->post('/admin/master/categories', ['name' => 'Obat Keras', 'is_restricted' => '1'])->assertSessionHas('success');
        $category = Category::query()->where('name', 'Obat Keras')->sole();
        $this->assertTrue($category->is_restricted);
        $this->assertSame('obat-keras', $category->slug);

        $this->post('/admin/master/categories', ['name' => 'Obat Keras'])->assertSessionHasErrors('name');

        $this->put("/admin/master/categories/{$category->id}", ['name' => 'Obat Resep'])->assertSessionHas('success');
        $this->assertFalse($category->fresh()->is_restricted);

        Product::factory()->create(['category_id' => $category->id]);
        $this->delete("/admin/master/categories/{$category->id}")->assertSessionHas('error');
        $this->assertModelExists($category);

        $this->post('/admin/master/banned-words', ['word' => '  Senjata   Api '])->assertSessionHas('success');
        $this->assertDatabaseHas('banned_words', ['word' => 'senjata api']);
        $this->post('/admin/master/banned-words', ['word' => 'SENJATA API'])->assertSessionHasErrors('word');

        $this->delete('/admin/master/banned-words/'.BannedWord::query()->sole()->id)->assertSessionHas('success');
        $this->assertDatabaseCount('banned_words', 0);

        $this->get('/admin/master/cities')->assertOk();
    }

    public function test_master_data_forbidden_for_non_admin(): void
    {
        $this->actingAs(User::factory()->create())->post('/admin/master/categories', ['name' => 'Hack'])->assertForbidden();
        $this->assertDatabaseMissing('categories', ['name' => 'Hack']);
    }
}
