<?php

namespace Tests\Feature\Extras;

use App\Enums\OrderStatus;
use App\Enums\TripStatus;
use App\Models\BuyerRating;
use App\Models\Message;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Trip;
use App\Models\User;
use App\Services\ChatService;
use App\Services\SellerStatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Statistik penjual, badge terpercaya, rating pembeli, ban penjual. */
class SellerExtrasTest extends TestCase
{
    use RefreshDatabase;

    public function test_stats_page_shows_weekly_totals_and_top_products(): void
    {
        $seller = User::factory()->seller()->create();
        $trip = Trip::factory()->open()->create(['seller_id' => $seller->id]);
        $order = Order::factory()->for($trip)->status(OrderStatus::Completed)->create(['seller_id' => $seller->id, 'grand_total' => 120000, 'fee_total' => 15000]);
        OrderItem::factory()->for($order)->create(['product_name_snapshot' => 'Bakpia Kukus', 'qty' => 3]);
        Order::factory()->for($trip)->status(OrderStatus::Cancelled)->create(['seller_id' => $seller->id, 'grand_total' => 999000]);

        $response = $this->actingAs($seller)->get('/seller/stats')->assertOk()->assertSee('Bakpia Kukus');
        $this->assertSame(1, $response->viewData('totals')['orders']);
        $this->assertSame(15000, $response->viewData('totals')['fee']);
        $this->assertSame(15000, array_sum(array_column($response->viewData('feeWeekly'), 'total')));
    }

    public function test_stats_page_is_for_sellers_only(): void
    {
        $this->actingAs(User::factory()->create())->get('/seller/stats')->assertForbidden();
    }

    public function test_median_response_minutes(): void
    {
        $seller = User::factory()->seller()->create();
        $chat = app(ChatService::class);

        foreach ([10, 30, 50] as $i => $minutes) {
            $buyer = User::factory()->create();
            $conversation = $chat->startBuyerSeller($buyer, $seller);
            $asked = $chat->send($conversation, $buyer, "Halo {$i}");
            $answered = $chat->send($conversation, $seller, 'Siap kak');
            Message::query()->whereKey($asked->id)->update(['created_at' => now()->subHours(2)]);
            Message::query()->whereKey($answered->id)->update(['created_at' => now()->subHours(2)->addMinutes($minutes)]);
        }

        $this->assertSame(30, app(SellerStatsService::class)->medianResponseMinutes($seller->id));
    }

    public function test_recalculate_command_sets_trusted_badge(): void
    {
        $trusted = User::factory()->seller()->create();
        $trusted->sellerProfile->forceFill(['rating_avg' => 4.8])->save();
        Order::factory()->status(OrderStatus::Completed)->count(20)->create(['seller_id' => $trusted->id]);
        Trip::factory()->create(['seller_id' => $trusted->id, 'status' => TripStatus::Finished]);

        $newbie = User::factory()->seller()->create();
        $newbie->sellerProfile->forceFill(['rating_avg' => 5.0, 'is_trusted' => true])->save();
        Order::factory()->status(OrderStatus::Completed)->count(3)->create(['seller_id' => $newbie->id]);

        $this->artisan('jastip:recalculate-seller-stats')->assertSuccessful();

        $profile = $trusted->sellerProfile->fresh();
        $this->assertTrue($profile->is_trusted);
        $this->assertSame(20, $profile->completed_orders_count);
        $this->assertSame(1, $profile->completed_trips_count);
        $this->assertFalse($newbie->sellerProfile->fresh()->is_trusted);
    }

    public function test_seller_rates_buyer_once_after_completion(): void
    {
        $order = Order::factory()->status(OrderStatus::Completed)->create();
        $seller = $order->seller;

        $this->actingAs($seller)->get("/seller/orders/{$order->id}")->assertOk()->assertSee('Nilai pembeli ini');
        $this->post("/seller/orders/{$order->id}/buyer-rating", ['rating_payment' => 6, 'rating_communication' => 0])
            ->assertSessionHasErrors(['rating_payment', 'rating_communication']);
        $this->post("/seller/orders/{$order->id}/buyer-rating", ['rating_payment' => 5, 'rating_communication' => 4, 'note' => 'Cepat transfer'])
            ->assertSessionHas('success');
        $this->post("/seller/orders/{$order->id}/buyer-rating", ['rating_payment' => 1, 'rating_communication' => 1])->assertSessionHas('error');

        $this->assertSame(1, BuyerRating::query()->count());
        $this->get("/seller/orders/{$order->id}")->assertSee('tepat bayar')->assertDontSee('Nilai pembeli ini');
    }

    public function test_buyer_rating_rules(): void
    {
        $paid = Order::factory()->status(OrderStatus::Paid)->create();
        $this->actingAs($paid->seller)->post("/seller/orders/{$paid->id}/buyer-rating", ['rating_payment' => 5, 'rating_communication' => 5])
            ->assertSessionHas('error');

        $done = Order::factory()->status(OrderStatus::Completed)->create();
        $this->actingAs(User::factory()->seller()->create())->post("/seller/orders/{$done->id}/buyer-rating", ['rating_payment' => 5, 'rating_communication' => 5])
            ->assertForbidden();
        $this->assertSame(0, BuyerRating::query()->count());
    }

    public function test_banning_seller_hides_open_trips(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->seller()->create();
        $open = Trip::factory()->open()->create(['seller_id' => $seller->id]);
        $finished = Trip::factory()->create(['seller_id' => $seller->id, 'status' => TripStatus::Finished]);

        $this->actingAs($admin)->post("/admin/users/{$seller->id}/ban", ['reason' => 'Penipuan berulang'])->assertSessionHas('success');

        $this->assertSame(TripStatus::Hidden, $open->fresh()->status);
        $this->assertSame(TripStatus::Finished, $finished->fresh()->status);
    }
}
