<?php

namespace Tests\Feature\Reviews;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Services\ReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function delivered(): Order
    {
        return Order::factory()->status(OrderStatus::Delivered)->create(['delivered_at' => now()->subDay()]);
    }

    public function test_two_stars_without_text_is_rejected_with_text_accepted(): void
    {
        $order = $this->delivered();

        $this->actingAs($order->buyer)->post("/orders/{$order->id}/review", ['rating' => 2])
            ->assertSessionHasErrors('comment');

        $this->actingAs($order->buyer)->post("/orders/{$order->id}/review", [
            'rating' => 2, 'comment' => 'Barang telat seminggu dan kardus penyok.',
            'rating_accuracy' => 3, 'rating_communication' => 2, 'rating_timeliness' => 1,
            'tags' => ['Fast response'],
            'photos' => [UploadedFile::fake()->image('a.jpg')],
        ])->assertRedirect("/orders/{$order->id}");

        $order->refresh();
        $this->assertSame(OrderStatus::Completed, $order->status);
        $review = Review::sole();
        $this->assertSame(1, $review->photos()->count());
        $profile = $order->seller->sellerProfile->fresh();
        $this->assertEquals(2.0, $profile->rating_avg);
        $this->assertSame(1, $profile->rating_count);
    }

    public function test_second_review_for_same_order_is_rejected(): void
    {
        $order = $this->delivered();
        $this->actingAs($order->buyer)->post("/orders/{$order->id}/review", ['rating' => 5]);

        $this->actingAs($order->buyer)->post("/orders/{$order->id}/review", ['rating' => 1, 'comment' => 'ganti pikiran ternyata jelek'])
            ->assertForbidden();
        $this->assertSame(1, Review::count());
    }

    public function test_cannot_review_before_delivery_or_other_order(): void
    {
        $paid = Order::factory()->status(OrderStatus::Paid)->create();
        $this->actingAs($paid->buyer)->post("/orders/{$paid->id}/review", ['rating' => 5])->assertForbidden();

        $order = $this->delivered();
        $this->actingAs(User::factory()->create())->post("/orders/{$order->id}/review", ['rating' => 5])->assertNotFound();
    }

    public function test_review_window_thirty_days(): void
    {
        $order = Order::factory()->status(OrderStatus::Completed)->create(['delivered_at' => now()->subDays(31)]);

        $this->actingAs($order->buyer)->post("/orders/{$order->id}/review", ['rating' => 5])->assertForbidden();
    }

    public function test_more_than_three_photos_rejected(): void
    {
        $order = $this->delivered();

        $this->actingAs($order->buyer)->post("/orders/{$order->id}/review", [
            'rating' => 5, 'photos' => array_map(fn ($i) => UploadedFile::fake()->image("{$i}.jpg"), range(1, 4)),
        ])->assertSessionHasErrors('photos');
    }

    public function test_edit_once_within_seven_days_and_average_updates(): void
    {
        $order = $this->delivered();
        $this->actingAs($order->buyer)->post("/orders/{$order->id}/review", ['rating' => 5]);

        $this->actingAs($order->buyer)->put("/orders/{$order->id}/review", ['rating' => 4])->assertRedirect();
        $this->assertEquals(4.0, $order->seller->sellerProfile->fresh()->rating_avg);

        $this->actingAs($order->buyer)->put("/orders/{$order->id}/review", ['rating' => 3])->assertForbidden();
    }

    public function test_seller_replies_once(): void
    {
        $order = $this->delivered();
        $this->actingAs($order->buyer)->post("/orders/{$order->id}/review", ['rating' => 5]);
        $review = Review::sole();

        $this->actingAs($order->seller)->post("/seller/reviews/{$review->id}/reply", ['reply' => 'Terima kasih kak!'])->assertRedirect();
        $this->actingAs($order->seller)->post("/seller/reviews/{$review->id}/reply", ['reply' => 'Balasan kedua'])->assertForbidden();
        $this->actingAs(User::factory()->seller()->create())->post("/seller/reviews/{$review->id}/reply", ['reply' => 'x'])->assertForbidden();

        $this->assertSame('Terima kasih kak!', $review->fresh()->seller_reply);
    }

    public function test_anonymous_review_masks_name_on_seller_page(): void
    {
        $buyer = User::factory()->create(['name' => 'Hanifah']);
        $order = Order::factory()->for($buyer, 'buyer')->status(OrderStatus::Delivered)->create(['delivered_at' => now()]);
        $this->actingAs($buyer)->post("/orders/{$order->id}/review", ['rating' => 5, 'comment' => 'Mantap sekali', 'is_anonymous' => '1']);

        // Dilihat orang lain (tamu): nama asli tidak muncul di mana pun.
        auth()->logout();
        $this->get("/sellers/{$order->seller_id}")->assertOk()->assertSee('H***h')->assertDontSee('Hanifah')->assertSee('Mantap sekali');
    }

    public function test_hidden_review_excluded_from_average(): void
    {
        $order1 = $this->delivered();
        $this->actingAs($order1->buyer)->post("/orders/{$order1->id}/review", ['rating' => 5]);
        $order2 = Order::factory()->status(OrderStatus::Delivered)->create(['delivered_at' => now(), 'seller_id' => $order1->seller_id, 'trip_id' => $order1->trip_id]);
        $this->actingAs($order2->buyer)->post("/orders/{$order2->id}/review", ['rating' => 1, 'comment' => 'Penipu tidak sopan']);

        $review = Review::where('rating', 1)->sole();
        app(ReviewService::class)->setHidden($review, true);

        $this->assertEquals(5.0, $order1->seller->sellerProfile->fresh()->rating_avg);
        $this->assertSame(1, $order1->seller->sellerProfile->fresh()->rating_count);
    }
}
