<?php

namespace Tests\Feature\Chat;

use App\Enums\ConversationType;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\Report;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversationAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Driver reverb dipakai hanya untuk menandatangani auth channel (tanpa koneksi jaringan).
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret',
            'broadcasting.connections.reverb.app_id' => '1',
        ]);
        // Channel terdaftar pada driver saat boot (null di phpunit) → daftarkan ulang ke driver reverb.
        require base_path('routes/channels.php');
    }

    private function authChannel(User $user, string $channel)
    {
        return $this->actingAs($user)->post('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => $channel,
        ]);
    }

    public function test_buyer_seller_conversation_is_reused(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->seller()->create();
        $chat = app(ChatService::class);

        $a = $chat->startBuyerSeller($buyer, $seller);
        $b = $chat->startBuyerSeller($buyer, $seller);

        $this->assertTrue($a->is($b));
        $this->assertSame(ConversationType::BuyerSeller, $a->type);
        $this->assertSame(2, $a->participants()->count());
    }

    public function test_order_conversation_is_separate_per_order(): void
    {
        $order = Order::factory()->create();
        $chat = app(ChatService::class);

        $general = $chat->startBuyerSeller($order->buyer, $order->seller);
        $forOrder = $chat->startBuyerSeller($order->buyer, $order->seller, $order);

        $this->assertFalse($general->is($forOrder));
        $this->assertSame($order->id, $forOrder->order_id);
    }

    public function test_participant_can_subscribe_but_stranger_cannot(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->seller()->create();
        $conversation = app(ChatService::class)->startBuyerSeller($buyer, $seller);
        $channel = "private-conversation.{$conversation->id}";

        $this->authChannel($buyer, $channel)->assertOk();
        $this->authChannel($seller, $channel)->assertOk();
        $this->authChannel(User::factory()->create(), $channel)->assertForbidden();
    }

    public function test_admin_cannot_read_private_chat_unless_reported(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->seller()->create();
        $admin = User::factory()->admin()->create();
        $conversation = app(ChatService::class)->startBuyerSeller($buyer, $seller);

        $this->assertFalse($admin->can('view', $conversation));

        $report = new Report(['reason' => 'abusive', 'description' => 'kasar']);
        $report->forceFill(['reporter_id' => $buyer->id, 'reportable_type' => $conversation->getMorphClass(), 'reportable_id' => $conversation->id])->save();

        $this->assertTrue($admin->fresh()->can('view', $conversation->fresh()));
    }

    public function test_support_conversation_includes_admins(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $conversation = app(ChatService::class)->startSupport($user, 'Tidak bisa upload bukti');

        $this->assertSame(ConversationType::Support, $conversation->type);
        $this->assertTrue($conversation->hasParticipant($admin));
        $this->assertTrue($admin->can('view', $conversation));
    }

    public function test_user_notification_channel_is_private_to_owner(): void
    {
        $user = User::factory()->create();

        $this->authChannel($user, "private-App.Models.User.{$user->id}")->assertOk();
        $this->authChannel(User::factory()->create(), "private-App.Models.User.{$user->id}")->assertForbidden();
    }

    public function test_dispute_conversation_has_buyer_seller_and_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $order = Order::factory()->create();

        $conversation = app(ChatService::class)->startDispute($order);

        $this->assertSame(ConversationType::Dispute, $conversation->type);
        foreach ([$order->buyer, $order->seller, $admin] as $user) {
            $this->assertTrue($conversation->hasParticipant($user));
        }
        $this->assertInstanceOf(Conversation::class, $conversation);
    }
}
