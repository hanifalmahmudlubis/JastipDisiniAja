<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Models\BannedWord;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Setiap halaman admin bisa dirender dengan data (menangkap error Blade). */
class AdminSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_admin_pages_render(): void
    {
        $admin = User::factory()->admin()->create();
        $order = Order::factory()->status(OrderStatus::Completed)->create();
        Review::query()->forceCreate(['order_id' => $order->id, 'buyer_id' => $order->buyer_id, 'seller_id' => $order->seller_id, 'rating' => 4, 'comment' => 'Mantap']);
        Product::factory()->create(['status' => ProductStatus::Hidden, 'held_reason' => 'Melanggar']);
        Trip::factory()->open()->create();
        Category::factory()->create();
        BannedWord::create(['word' => 'narkoba']);

        $pages = [
            '/admin', '/admin/users', "/admin/users/{$order->seller_id}", '/admin/orders', "/admin/orders/{$order->id}",
            '/admin/moderation', '/admin/moderation?tab=products', '/admin/moderation?tab=trips', '/admin/moderation?tab=reviews&hidden=1',
            '/admin/reports', '/admin/reports?status=resolved', '/admin/disputes', '/admin/disputes?status=decided', '/admin/support',
            '/admin/master/categories', '/admin/master/banned-words', '/admin/master/cities?q=a', '/admin/settings',
            '/admin/audit-logs', '/admin/login-logs', '/admin/integrations', '/admin/banners', '/admin/banners/create', '/admin/seller-applications',
        ];

        $this->actingAs($admin);
        foreach ($pages as $page) {
            $this->get($page)->assertOk();
        }
    }
}
