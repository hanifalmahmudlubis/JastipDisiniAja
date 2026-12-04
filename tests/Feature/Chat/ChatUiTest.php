<?php

namespace Tests\Feature\Chat;

use App\Livewire\ChatRoom;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\Trip;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ChatUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_inbox_lists_only_own_conversations(): void
    {
        $chat = app(ChatService::class);
        $buyer = User::factory()->create();
        $mine = $chat->startBuyerSeller($buyer, User::factory()->seller()->create());
        $chat->send($mine, $buyer, 'Pesan milikku');
        $other = $chat->startBuyerSeller(User::factory()->create(), User::factory()->seller()->create());
        $chat->send($other, $other->participants()->first()->user, 'Rahasia orang lain');

        $this->actingAs($buyer)->get('/chat')->assertOk()->assertSee('Pesan milikku')->assertDontSee('Rahasia orang lain');
    }

    public function test_opening_conversation_marks_read_and_reduces_unread(): void
    {
        $chat = app(ChatService::class);
        $buyer = User::factory()->create();
        $seller = User::factory()->seller()->create();
        $conversation = $chat->startBuyerSeller($buyer, $seller);
        $chat->send($conversation, $buyer, 'Halo kak');
        $chat->send($conversation, $buyer, 'Masih buka?');

        $this->assertSame(2, $chat->unreadCount($seller));
        $this->actingAs($seller)->get("/chat/{$conversation->id}")->assertOk()->assertSee('Masih buka?');
        $this->assertSame(0, $chat->unreadCount($seller));
    }

    public function test_non_participant_gets_404(): void
    {
        $conversation = app(ChatService::class)->startBuyerSeller(User::factory()->create(), User::factory()->seller()->create());

        $this->actingAs(User::factory()->create())->get("/chat/{$conversation->id}")->assertNotFound();
    }

    public function test_chat_seller_button_creates_conversation_and_redirects(): void
    {
        $trip = Trip::factory()->open()->create();
        $buyer = User::factory()->create();

        $response = $this->actingAs($buyer)->post('/chat/start', ['seller_id' => $trip->seller_id, 'trip_id' => $trip->id]);

        $conversation = Conversation::sole();
        $response->assertRedirect("/chat/{$conversation->id}");
        $this->assertTrue($conversation->hasParticipant($buyer));
    }

    public function test_cannot_start_chat_with_non_seller(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/chat/start', ['seller_id' => User::factory()->create()->id])
            ->assertSessionHasErrors('seller_id');
    }

    public function test_order_chat_requires_order_party(): void
    {
        $order = Order::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post('/chat/start', ['seller_id' => $order->seller_id, 'order_id' => $order->id])
            ->assertForbidden();
    }

    public function test_support_chat_creates_conversation_with_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->post('/chat/support', ['subject' => 'Bukti bayar tidak bisa diunggah'])->assertRedirect();

        $this->assertTrue(Conversation::sole()->hasParticipant($admin));
    }

    public function test_chat_room_component_sends_message(): void
    {
        $buyer = User::factory()->create();
        $conversation = app(ChatService::class)->startBuyerSeller($buyer, User::factory()->seller()->create());

        Livewire::actingAs($buyer)->test(ChatRoom::class, ['conversation' => $conversation])
            ->set('body', 'Dari komponen')
            ->call('send')
            ->assertSet('body', '')
            ->assertSee('Dari komponen');
    }

    public function test_chat_room_rejects_tampered_conversation_for_stranger(): void
    {
        $conversation = app(ChatService::class)->startBuyerSeller(User::factory()->create(), User::factory()->seller()->create());

        Livewire::actingAs(User::factory()->create())->test(ChatRoom::class, ['conversation' => $conversation])
            ->assertForbidden();
    }
}
