<?php

namespace Tests\Feature\Chat;

use App\Events\MessageSent;
use App\Exceptions\DomainRuleException;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SendMessageTest extends TestCase
{
    use RefreshDatabase;

    private ChatService $chat;

    private User $buyer;

    private User $seller;

    private Conversation $conversation;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->chat = app(ChatService::class);
        $this->buyer = User::factory()->create();
        $this->seller = User::factory()->seller()->create();
        $this->conversation = $this->chat->startBuyerSeller($this->buyer, $this->seller);
    }

    public function test_message_is_saved_and_broadcast_on_private_channel(): void
    {
        Event::fake([MessageSent::class]);

        $message = $this->chat->send($this->conversation, $this->buyer, 'Kak, ukuran L ada?');

        $this->assertSame('Kak, ukuran L ada?', $message->body);
        $this->assertNotNull($this->conversation->fresh()->last_message_at);
        Event::assertDispatched(MessageSent::class, function (MessageSent $event) {
            $channel = $event->broadcastOn()[0];

            return $channel instanceof PrivateChannel && $channel->name === "private-conversation.{$this->conversation->id}";
        });
    }

    public function test_non_participant_cannot_send(): void
    {
        $this->expectException(DomainRuleException::class);
        $this->chat->send($this->conversation, User::factory()->create(), 'halo');
    }

    public function test_blocked_user_cannot_send(): void
    {
        $this->chat->block($this->seller, $this->buyer);

        $this->expectException(DomainRuleException::class);
        $this->chat->send($this->conversation, $this->buyer, 'masih bisa?');
    }

    public function test_rate_limit_per_minute(): void
    {
        Setting::put('chat_rate_per_minute', 3);

        for ($i = 0; $i < 3; $i++) {
            $this->chat->send($this->conversation, $this->buyer, "pesan {$i}");
        }

        $this->expectException(DomainRuleException::class);
        $this->chat->send($this->conversation, $this->buyer, 'kebanyakan');
    }

    public function test_empty_message_rejected(): void
    {
        $this->expectException(DomainRuleException::class);
        $this->chat->send($this->conversation, $this->buyer, '   ');
    }

    public function test_image_attachment_is_private_and_only_participants_download(): void
    {
        $message = $this->chat->send($this->conversation, $this->buyer, null, UploadedFile::fake()->image('foto.jpg'));

        Storage::disk('local')->assertExists($message->attachment_path);
        $this->assertStringStartsWith("chat/{$this->conversation->id}/", $message->attachment_path);

        $this->actingAs($this->seller)->get("/files/messages/{$message->id}")->assertOk();
        $this->actingAs(User::factory()->create())->get("/files/messages/{$message->id}")->assertForbidden();
    }

    public function test_script_in_body_is_escaped_in_chat_page(): void
    {
        $this->chat->send($this->conversation, $this->buyer, '<script>alert(1)</script>');

        $this->actingAs($this->seller)->get("/chat/{$this->conversation->id}")
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_order_card_must_belong_to_participants(): void
    {
        $foreignOrder = Order::factory()->create();

        $this->expectException(DomainRuleException::class);
        $this->chat->send($this->conversation, $this->buyer, 'lihat ini', null, 'order', $foreignOrder->id);
    }

    public function test_hidden_conversation_reappears_on_new_message(): void
    {
        $this->chat->hide($this->conversation, $this->seller);
        $this->chat->send($this->conversation, $this->buyer, 'halo lagi');

        $this->assertNull($this->conversation->participants()->where('user_id', $this->seller->id)->value('hidden_at'));
        $this->assertSame(1, Message::count());
    }
}
