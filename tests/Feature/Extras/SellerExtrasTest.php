<?php

namespace Tests\Feature\Extras;

use App\Enums\OrderStatus;
use App\Enums\TripStatus;
use App\Models\Message;
use App\Models\Order;
use App\Models\Trip;
use App\Models\User;
use App\Services\ChatService;
use App\Services\SellerStatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Badge terpercaya, waktu respons penjual, ban penjual. */
class SellerExtrasTest extends TestCase
{
    use RefreshDatabase;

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
