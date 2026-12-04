<?php

namespace Tests\Feature\Seeders;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Banner;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Trip;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_builds_usable_data_and_is_idempotent(): void
    {
        Storage::fake('public');
        $this->seed(DemoSeeder::class);

        $this->assertSame(1, User::query()->where('role', UserRole::Admin)->count());
        $this->assertSame(3, User::query()->where('role', UserRole::Seller)->count());
        $this->assertSame(5, Trip::query()->count());
        $this->assertSame(10, Order::query()->count());
        $this->assertSame(2, Order::query()->where('status', OrderStatus::Completed)->count());
        $this->assertSame(2, Review::query()->count());

        // Setiap produk, trip, dan banner punya gambar yang benar-benar tersalin ke disk public.
        $this->assertSame(20, Product::query()->count());
        Product::query()->with('images')->get()->each(function (Product $product) {
            $this->assertCount(1, $product->images, $product->name);
            Storage::disk('public')->assertExists($product->images->first()->path);
        });
        Trip::query()->get()->each(fn (Trip $trip) => Storage::disk('public')->assertExists($trip->cover_path));
        $this->assertSame(3, Banner::query()->active()->count());
        Banner::query()->get()->each(fn (Banner $banner) => Storage::disk('public')->assertExists($banner->path));
        $this->assertTrue(Product::query()->where('name', 'Bakpia Coklat Susu Keju isi 20')->exists());

        $this->seed(DemoSeeder::class); // kedua kali dilewati
        $this->assertSame(10, Order::query()->count());

        // Halaman utama bisa dibuka dengan data demo.
        $buyer = User::query()->where('email', 'hanif@jastipku.test')->sole();
        $this->get('/')->assertOk();
        $this->actingAs($buyer)->get('/orders')->assertOk();
        $seller = User::query()->where('email', 'rina@jastipku.test')->sole();
        $this->actingAs($seller)->get('/seller')->assertOk();
    }
}
