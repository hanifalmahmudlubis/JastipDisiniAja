<?php

namespace Tests\Feature\Public;

use App\Enums\ProductStatus;
use App\Enums\TripStatus;
use App\Models\City;
use App\Models\Product;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BrowseTripsTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_lists_open_trips_but_not_drafts_or_hidden(): void
    {
        Trip::factory()->open()->create(['title' => 'Trip Buka Bandung']);
        Trip::factory()->create(['title' => 'Trip Masih Draf']);
        Trip::factory()->status(TripStatus::Hidden)->create(['title' => 'Trip Disembunyikan']);

        $this->get('/')->assertOk()
            ->assertSee('Trip Buka Bandung')
            ->assertDontSee('Trip Masih Draf')
            ->assertDontSee('Trip Disembunyikan');
    }

    public function test_filter_by_destination_city(): void
    {
        $bandung = City::factory()->create(['name' => 'Kota Bandung']);
        Trip::factory()->open()->create(['destination_city_id' => $bandung->id, 'title' => 'Ke Bandung']);
        Trip::factory()->open()->create(['title' => 'Ke Tempat Lain']);

        $this->get("/trips?city={$bandung->id}")->assertOk()
            ->assertSee('Ke Bandung')->assertDontSee('Ke Tempat Lain');
    }

    public function test_search_matches_product_name(): void
    {
        $trip = Trip::factory()->open()->create(['title' => 'Oleh-oleh Bogor']);
        Product::factory()->for($trip)->create(['name' => 'Brownies Lapis']);
        Trip::factory()->open()->create(['title' => 'Fashion Bandung']);

        $this->get('/trips?q=brownies')->assertOk()
            ->assertSee('Oleh-oleh Bogor')->assertDontSee('Fashion Bandung');
    }

    public function test_sort_closing_soon_first(): void
    {
        Trip::factory()->open()->create(['title' => 'Tutup Lama', 'close_order_at' => now()->addDays(5)]);
        Trip::factory()->open()->create(['title' => 'Tutup Besok', 'close_order_at' => now()->addDay()]);

        $this->get('/trips?sort=closing')->assertOk()->assertSeeInOrder(['Tutup Besok', 'Tutup Lama']);
    }

    public function test_filter_by_date_inside_trip_window(): void
    {
        Trip::factory()->open()->create(['title' => 'Trip Januari', 'depart_date' => '2027-01-10', 'return_date' => '2027-01-14', 'close_order_at' => '2027-01-09 12:00:00']);
        Trip::factory()->open()->create(['title' => 'Trip Februari', 'depart_date' => '2027-02-10', 'return_date' => '2027-02-14', 'close_order_at' => '2027-02-09 12:00:00']);

        $this->get('/trips?date=2027-01-12')->assertSee('Trip Januari')->assertDontSee('Trip Februari');
    }

    public function test_draft_trip_is_404_for_public_but_visible_to_owner(): void
    {
        $trip = Trip::factory()->create();

        $this->get("/trips/{$trip->id}")->assertNotFound();
        $this->actingAs(User::factory()->create())->get("/trips/{$trip->id}")->assertNotFound();
        $this->actingAs($trip->seller)->get("/trips/{$trip->id}")->assertOk();
    }

    public function test_trip_detail_hides_held_and_hidden_products(): void
    {
        $trip = Trip::factory()->open()->create();
        Product::factory()->for($trip)->create(['name' => 'Produk Aman']);
        Product::factory()->for($trip)->create(['name' => 'Produk Ditahan', 'status' => ProductStatus::Held]);
        Product::factory()->for($trip)->create(['name' => 'Produk Disembunyikan', 'status' => ProductStatus::Hidden]);

        $this->get("/trips/{$trip->id}")->assertOk()
            ->assertSee('Produk Aman')->assertDontSee('Produk Ditahan')->assertDontSee('Produk Disembunyikan');
    }

    public function test_product_page_requires_product_of_that_trip(): void
    {
        $trip = Trip::factory()->open()->create();
        $product = Product::factory()->for($trip)->create(['name' => 'Kaos Dago']);
        $other = Product::factory()->for(Trip::factory()->open())->create();

        $this->get("/trips/{$trip->id}/products/{$product->id}")->assertOk()->assertSee('Kaos Dago');
        $this->get("/trips/{$trip->id}/products/{$other->id}")->assertNotFound();
    }

    public function test_held_product_page_is_404(): void
    {
        $trip = Trip::factory()->open()->create();
        $product = Product::factory()->for($trip)->create(['status' => ProductStatus::Held]);

        $this->get("/trips/{$trip->id}/products/{$product->id}")->assertNotFound();
    }

    public function test_seller_profile_page(): void
    {
        $seller = User::factory()->seller()->create();
        Trip::factory()->for($seller, 'seller')->open()->create(['title' => 'Trip Penjual Ini']);

        $this->get("/sellers/{$seller->id}")->assertOk()->assertSee('Trip Penjual Ini');
        $this->get('/sellers/'.User::factory()->create()->id)->assertNotFound();
    }

    public function test_trip_list_avoids_n_plus_one(): void
    {
        Trip::factory()->open()->count(12)->has(Product::factory()->count(2))->create();

        DB::enableQueryLog();
        $this->get('/trips')->assertOk();
        $count = count(DB::getQueryLog());

        $this->assertLessThanOrEqual(15, $count, "Halaman /trips menjalankan {$count} query");
    }
}
