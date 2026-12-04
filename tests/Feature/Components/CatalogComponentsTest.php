<?php

namespace Tests\Feature\Components;

use App\Enums\OrderStatus;
use App\Models\City;
use App\Models\Order;
use App\Models\Product;
use App\Models\Trip;
use App\Models\User;
use App\Support\Palette;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class CatalogComponentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_trip_card_shows_route_and_links_to_trip(): void
    {
        $trip = Trip::factory()->open()->create([
            'origin_city_id' => City::factory()->create(['name' => 'Kota Medan'])->id,
            'destination_city_id' => City::factory()->create(['name' => 'Kota Bandung'])->id,
        ]);
        $trip->loadCount('products')->load(['originCity', 'destinationCity', 'seller.sellerProfile']);

        $html = Blade::render('<x-trip-card :trip="$trip" />', ['trip' => $trip]);

        $this->assertStringContainsString('Medan', $html);
        $this->assertStringContainsString('Bandung', $html);
        $this->assertStringContainsString(route('trips.show', $trip), $html);
        $this->assertStringNotContainsString('hover:-translate-y', $html); // UI tenang: tanpa efek melompat
    }

    public function test_product_card_shows_sold_out(): void
    {
        $product = Product::factory()->quota(3, 3)->create(['name' => 'Kaos Dago']);

        $html = Blade::render('<x-product-card :product="$product" />', ['product' => $product->load('images', 'trip')]);

        $this->assertStringContainsString('Kaos Dago', $html);
        $this->assertStringContainsString('Kuota habis', $html);
    }

    public function test_product_card_shows_price_plus_fee(): void
    {
        $product = Product::factory()->create(['estimated_price' => 85000, 'jastip_fee' => 10000]);

        $html = Blade::render('<x-product-card :product="$product" />', ['product' => $product->load('images', 'trip')]);

        $this->assertStringContainsString('Rp85.000', $html);
        $this->assertStringContainsString('Rp10.000', $html);
    }

    public function test_seller_badge_shows_rating_and_verified(): void
    {
        $seller = User::factory()->seller()->create();
        $seller->sellerProfile->forceFill(['rating_avg' => 4.8, 'rating_count' => 126, 'shop_name' => 'Toko Rina'])->save();

        $html = Blade::render('<x-seller-badge :seller="$seller" />', ['seller' => $seller->load('sellerProfile')]);

        $this->assertStringContainsString('Toko Rina', $html);
        $this->assertStringContainsString('Terverifikasi', $html);
        $this->assertStringContainsString('4.8', $html);
        $this->assertStringContainsString('(126)', $html);
    }

    public function test_seller_badge_without_reviews_says_new(): void
    {
        $seller = User::factory()->seller()->create();

        $html = Blade::render('<x-seller-badge :seller="$seller" />', ['seller' => $seller->load('sellerProfile')]);

        $this->assertStringContainsString('Baru', $html);
    }

    public function test_countdown_exposes_utc_deadline(): void
    {
        $html = Blade::render('<x-countdown :until="$t" />', ['t' => Carbon::parse('2027-01-10 07:00:00', 'UTC')]);

        $this->assertStringContainsString('2027-01-10T07:00:00', $html);
        $this->assertStringContainsString('<time', $html);
    }

    public function test_gradients_behind_white_text_use_dark_700_stops_for_contrast(): void
    {
        foreach (['Bandung', 'Bali', 'Medan', 'Yogyakarta', 'Jakarta', 'Surabaya', 'Malang', 'Padang', 'Makassar', 'Aceh'] as $city) {
            $this->assertMatchesRegularExpression('/^from-\w+-[789]00 to-\w+-[789]00$/', Palette::gradient($city), $city);
        }

        $home = $this->get('/')->getContent();
        $this->assertStringNotContainsString('from-teal-600 via-cyan-600', $home);
    }

    public function test_trip_card_shows_remaining_order_slots(): void
    {
        $trip = Trip::factory()->open()->create(['quota_orders' => 5]);
        Order::factory()->count(2)->for($trip)->create(['seller_id' => $trip->seller_id]);
        Order::factory()->for($trip)->status(OrderStatus::Cancelled)->create(['seller_id' => $trip->seller_id]);

        $card = Trip::query()->whereKey($trip->id)->withCardData()->sole();
        $html = Blade::render('<x-trip-card :trip="$trip" />', ['trip' => $card]);

        $this->assertStringContainsString('Sisa 3 slot', $html);
    }

    public function test_mobile_filter_drawer_is_an_accessible_dialog(): void
    {
        $html = $this->get('/trips')->getContent();

        $this->assertStringContainsString('role="dialog"', $html);
        $this->assertStringContainsString('x-trap', $html);
        $this->assertStringContainsString(':aria-expanded', $html);
        $this->assertStringContainsString('aria-controls="filter-trip"', $html);
    }

    public function test_palette_gives_stable_colorful_chip_per_name(): void
    {
        $this->assertSame(Palette::chip('Bandung'), Palette::chip('Bandung'));
        $this->assertMatchesRegularExpression('/bg-\w+-100 text-\w+-800/', Palette::chip('Yogyakarta'));
        $this->assertMatchesRegularExpression('/from-\w+-\d00 to-\w+-\d00/', Palette::gradient('Bali'));
    }
}
