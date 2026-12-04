<?php

namespace Tests\Feature\Social;

use App\Models\City;
use App\Models\Product;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\BookmarkClosingNotification;
use App\Notifications\TripPublishedNotification;
use App\Services\TripService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class FollowAndSubscribeTest extends TestCase
{
    use RefreshDatabase;

    public function test_follow_is_idempotent_and_toggles(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->seller()->create();

        $this->actingAs($buyer)->post("/sellers/{$seller->id}/follow")->assertRedirect();
        $this->actingAs($buyer)->post("/sellers/{$seller->id}/follow");
        $this->assertSame(1, $buyer->following()->count());

        $this->actingAs($buyer)->delete("/sellers/{$seller->id}/follow");
        $this->assertSame(0, $buyer->following()->count());
    }

    public function test_cannot_follow_self_or_non_seller(): void
    {
        $seller = User::factory()->seller()->create();

        $this->actingAs($seller)->post("/sellers/{$seller->id}/follow")->assertSessionHas('error');
        $this->actingAs(User::factory()->create())->post('/sellers/'.User::factory()->create()->id.'/follow')->assertNotFound();
    }

    public function test_city_subscription_and_bookmark_toggle(): void
    {
        $buyer = User::factory()->create();
        $city = City::factory()->create();
        $trip = Trip::factory()->open()->create();

        $this->actingAs($buyer)->post("/me/cities/{$city->id}")->assertRedirect();
        $this->actingAs($buyer)->post("/trips/{$trip->id}/bookmark")->assertRedirect();

        $this->assertTrue($buyer->subscribedCities->contains($city));
        $this->assertTrue($buyer->bookmarkedTrips->contains($trip));

        $this->actingAs($buyer)->get('/me/cities')->assertOk()->assertSee($city->name);
        $this->actingAs($buyer)->get('/me/bookmarks')->assertOk()->assertSee($trip->title);
        $this->actingAs($buyer)->get('/me/following')->assertOk();
    }

    public function test_publish_notifies_followers_and_city_subscribers_exactly_once(): void
    {
        Notification::fake();
        $seller = User::factory()->seller()->create();
        $trip = Trip::factory()->for($seller, 'seller')->create();
        Product::factory()->for($trip)->create();

        $both = User::factory()->create();
        $both->following()->attach($seller->id);
        $both->subscribedCities()->attach($trip->destination_city_id);
        $followerOnly = User::factory()->create();
        $followerOnly->following()->attach($seller->id);
        $cityOnly = User::factory()->create();
        $cityOnly->subscribedCities()->attach($trip->destination_city_id);
        $stranger = User::factory()->create();

        app(TripService::class)->publish($trip);

        Notification::assertSentToTimes($both, TripPublishedNotification::class, 1);
        Notification::assertSentToTimes($followerOnly, TripPublishedNotification::class, 1);
        Notification::assertSentToTimes($cityOnly, TripPublishedNotification::class, 1);
        Notification::assertNotSentTo($stranger, TripPublishedNotification::class);
        Notification::assertNotSentTo($seller, TripPublishedNotification::class);
    }

    public function test_bookmark_closing_reminder_sent_once(): void
    {
        Notification::fake();
        $buyer = User::factory()->create();
        $soon = Trip::factory()->open()->create(['close_order_at' => now()->addHours(5)]);
        $later = Trip::factory()->open()->create(['close_order_at' => now()->addDays(3)]);
        $buyer->bookmarkedTrips()->attach([$soon->id, $later->id]);

        Artisan::call('jastip:bookmark-reminders');
        Artisan::call('jastip:bookmark-reminders');

        Notification::assertSentToTimes($buyer, BookmarkClosingNotification::class, 1);
    }

    public function test_guest_follow_redirects_to_login(): void
    {
        $seller = User::factory()->seller()->create();

        $this->post("/sellers/{$seller->id}/follow")->assertRedirect('/login');
    }
}
