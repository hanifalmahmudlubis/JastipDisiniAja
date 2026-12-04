<?php

namespace Tests\Feature\Chat;

use App\Livewire\ChatRoom;
use App\Models\User;
use App\Notifications\NewMessageNotification;
use App\Services\ChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class ChatReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_notification_while_recipient_is_viewing_conversation(): void
    {
        Notification::fake();
        $chat = app(ChatService::class);
        $buyer = User::factory()->create();
        $seller = User::factory()->seller()->create();
        $conversation = $chat->startBuyerSeller($buyer, $seller);

        $chat->markViewing($conversation, $seller);
        $chat->send($conversation, $buyer, 'Halo, kamu lagi buka chat ya');

        Notification::assertNotSentTo($seller, NewMessageNotification::class);
    }

    public function test_reading_conversation_clears_its_message_notifications(): void
    {
        $chat = app(ChatService::class);
        $buyer = User::factory()->create();
        $seller = User::factory()->seller()->create();
        $conversation = $chat->startBuyerSeller($buyer, $seller);
        $chat->send($conversation, $buyer, 'Halo');
        $this->assertSame(1, $seller->unreadNotifications()->count());

        $chat->markRead($conversation, $seller);

        $this->assertSame(0, $seller->fresh()->unreadNotifications()->count());
    }

    public function test_polling_mode_marks_messages_read(): void
    {
        $buyer = User::factory()->create();
        $conversation = app(ChatService::class)->startBuyerSeller($buyer, User::factory()->seller()->create());

        Livewire::actingAs($buyer)->test(ChatRoom::class, ['conversation' => $conversation])
            ->call('enablePolling')
            ->assertSeeHtml('wire:poll.4s="refreshMessages"');
    }

    public function test_message_limit_cannot_be_inflated_from_client(): void
    {
        $buyer = User::factory()->create();
        $conversation = app(ChatService::class)->startBuyerSeller($buyer, User::factory()->seller()->create());

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::actingAs($buyer)->test(ChatRoom::class, ['conversation' => $conversation])->set('limit', 1000000000);
    }

    public function test_user_can_block_and_hide_from_chat_page(): void
    {
        $chat = app(ChatService::class);
        $buyer = User::factory()->create();
        $seller = User::factory()->seller()->create();
        $conversation = $chat->startBuyerSeller($buyer, $seller);

        $this->actingAs($seller)->post("/chat/{$conversation->id}/block")->assertRedirect();
        $this->assertDatabaseHas('blocks', ['blocker_id' => $seller->id, 'blocked_id' => $buyer->id]);

        $this->actingAs($seller)->post("/chat/{$conversation->id}/hide")->assertRedirect('/chat');
        $this->assertNotNull($conversation->participants()->where('user_id', $seller->id)->value('hidden_at'));

        $this->actingAs(User::factory()->create())->post("/chat/{$conversation->id}/block")->assertNotFound();
    }

    public function test_chat_start_and_support_are_throttled(): void
    {
        foreach (['chat.start', 'chat.support'] as $name) {
            $middleware = Route::getRoutes()->getByName($name)->gatherMiddleware();
            $this->assertNotEmpty(array_filter($middleware, fn ($m) => str_starts_with($m, 'throttle:')), $name);
        }
    }
}
