<?php

namespace Tests\Feature\Notifications;

use App\Enums\OrderStatus;
use App\Livewire\NotificationBell;
use App\Models\Order;
use App\Models\SellerProfile;
use App\Models\User;
use App\Notifications\NewMessageNotification;
use App\Notifications\OrderStatusChangedNotification;
use App\Notifications\SellerApplicationReviewedNotification;
use App\Services\ChatService;
use App\Services\OrderStatusService;
use App\Services\SellerApplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_change_notifies_the_other_party_not_the_actor(): void
    {
        Notification::fake();
        $order = Order::factory()->status(OrderStatus::WaitingVerification)->create();

        app(OrderStatusService::class)->transition($order, OrderStatus::Paid, $order->seller);

        Notification::assertSentTo($order->buyer, OrderStatusChangedNotification::class,
            fn ($n) => $n->toArray($order->buyer)['url'] === route('orders.show', $order));
        Notification::assertNotSentTo($order->seller, OrderStatusChangedNotification::class);
    }

    public function test_system_change_notifies_buyer_and_seller(): void
    {
        Notification::fake();
        $order = Order::factory()->create();

        app(OrderStatusService::class)->transition($order, OrderStatus::Cancelled, null, 'Batas bayar lewat');

        Notification::assertSentTo($order->buyer, OrderStatusChangedNotification::class);
        Notification::assertSentTo($order->seller, OrderStatusChangedNotification::class,
            fn ($n) => $n->toArray($order->seller)['url'] === route('seller.orders.show', $order));
    }

    public function test_seller_application_result_is_notified(): void
    {
        Notification::fake();
        $profile = SellerProfile::factory()->create();

        app(SellerApplicationService::class)->approve($profile, User::factory()->admin()->create());

        Notification::assertSentTo($profile->user, SellerApplicationReviewedNotification::class);
    }

    public function test_new_message_notifies_recipient_once_until_read(): void
    {
        Notification::fake();
        $chat = app(ChatService::class);
        $buyer = User::factory()->create();
        $seller = User::factory()->seller()->create();
        $conversation = $chat->startBuyerSeller($buyer, $seller);

        $chat->send($conversation, $buyer, 'Halo');
        $chat->send($conversation, $buyer, 'Kak?');

        Notification::assertSentToTimes($seller, NewMessageNotification::class, 1);
        Notification::assertNotSentTo($buyer, NewMessageNotification::class);
    }

    public function test_notifications_page_shows_only_own_and_marks_read(): void
    {
        $order = Order::factory()->status(OrderStatus::WaitingVerification)->create();
        app(OrderStatusService::class)->transition($order, OrderStatus::Paid, $order->seller);
        $buyer = $order->buyer;
        $this->assertSame(1, $buyer->unreadNotifications()->count());

        $this->actingAs(User::factory()->create())->get('/notifications')->assertOk()->assertDontSee($order->code);
        $this->actingAs($buyer)->get('/notifications')->assertOk()->assertSee($order->code);

        $this->actingAs($buyer)->post('/notifications/read-all')->assertRedirect();
        $this->assertSame(0, $buyer->fresh()->unreadNotifications()->count());
    }

    public function test_cannot_mark_someone_elses_notification(): void
    {
        $order = Order::factory()->status(OrderStatus::WaitingVerification)->create();
        app(OrderStatusService::class)->transition($order, OrderStatus::Paid, $order->seller);
        $notification = $order->buyer->notifications()->first();

        $this->actingAs(User::factory()->create())->post("/notifications/{$notification->id}/read")->assertNotFound();
    }

    public function test_bell_shows_unread_count(): void
    {
        $order = Order::factory()->status(OrderStatus::WaitingVerification)->create();
        app(OrderStatusService::class)->transition($order, OrderStatus::Paid, $order->seller);

        Livewire::actingAs($order->buyer)->test(NotificationBell::class)
            ->assertSet('unread', 1)
            ->assertSee('Pembayaran');
    }
}
