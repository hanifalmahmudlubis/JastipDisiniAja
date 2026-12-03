<?php

namespace Tests\Feature\Seller;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\TripStatus;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TripLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seller = User::factory()->seller()->create();
    }

    private function draft(): Trip
    {
        return Trip::factory()->for($this->seller, 'seller')->create();
    }

    public function test_publish_without_active_product_is_refused(): void
    {
        $trip = $this->draft();
        Product::factory()->for($trip)->create(['status' => ProductStatus::Held]);

        $this->actingAs($this->seller)->from("/seller/trips/{$trip->id}")
            ->post("/seller/trips/{$trip->id}/publish")
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'produk'));

        $this->assertSame(TripStatus::Draft, $trip->fresh()->status);
    }

    public function test_publish_with_product_opens_trip(): void
    {
        $trip = $this->draft();
        Product::factory()->for($trip)->create();

        $this->actingAs($this->seller)->post("/seller/trips/{$trip->id}/publish")->assertRedirect();

        $trip->refresh();
        $this->assertSame(TripStatus::Open, $trip->status);
        $this->assertNotNull($trip->published_at);
    }

    public function test_publish_refused_when_close_time_passed(): void
    {
        $trip = $this->draft();
        Product::factory()->for($trip)->create();
        $trip->forceFill(['close_order_at' => now()->subMinute()])->save();

        $this->actingAs($this->seller)->post("/seller/trips/{$trip->id}/publish")->assertSessionHas('error');
        $this->assertSame(TripStatus::Draft, $trip->fresh()->status);
    }

    public function test_close_and_reopen_with_extended_deadline(): void
    {
        $trip = Trip::factory()->for($this->seller, 'seller')->open()->create();

        $this->actingAs($this->seller)->post("/seller/trips/{$trip->id}/close")->assertRedirect();
        $this->assertSame(TripStatus::Closed, $trip->fresh()->status);

        $this->actingAs($this->seller)->post("/seller/trips/{$trip->id}/reopen", [
            'close_order_at' => $trip->depart_date->copy()->subHours(2)->format('Y-m-d\TH:i'),
        ])->assertRedirect();
        $this->assertSame(TripStatus::Open, $trip->fresh()->status);
    }

    public function test_reopen_cannot_extend_past_departure_day(): void
    {
        $trip = Trip::factory()->for($this->seller, 'seller')->status(TripStatus::Closed)->create();

        $this->actingAs($this->seller)->post("/seller/trips/{$trip->id}/reopen", [
            'close_order_at' => $trip->depart_date->copy()->addDays(2)->format('Y-m-d\TH:i'),
        ])->assertSessionHas('error');

        $this->assertSame(TripStatus::Closed, $trip->fresh()->status);
    }

    public function test_upload_routes_are_rate_limited(): void
    {
        foreach (['seller.trips.store', 'seller.trips.update', 'seller.trips.products.store', 'seller.trips.products.update'] as $name) {
            $this->assertContains('throttle:uploads', Route::getRoutes()->getByName($name)->gatherMiddleware(), $name);
        }
    }

    public function test_status_moves_forward_shopping_then_delivering(): void
    {
        $trip = Trip::factory()->for($this->seller, 'seller')->status(TripStatus::Closed)->create();

        $this->actingAs($this->seller)->post("/seller/trips/{$trip->id}/status", ['status' => 'shopping']);
        $this->assertSame(TripStatus::Shopping, $trip->fresh()->status);

        $this->actingAs($this->seller)->post("/seller/trips/{$trip->id}/status", ['status' => 'delivering']);
        $this->assertSame(TripStatus::Delivering, $trip->fresh()->status);

        $this->actingAs($this->seller)->post("/seller/trips/{$trip->id}/status", ['status' => 'open'])
            ->assertSessionHasErrors('status');
    }

    public function test_cancel_requires_reason(): void
    {
        $trip = Trip::factory()->for($this->seller, 'seller')->open()->create();

        $this->actingAs($this->seller)->post("/seller/trips/{$trip->id}/cancel", ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->actingAs($this->seller)->post("/seller/trips/{$trip->id}/cancel", ['reason' => 'Penerbangan dibatalkan maskapai'])
            ->assertRedirect();

        $trip->refresh();
        $this->assertSame(TripStatus::Cancelled, $trip->status);
        $this->assertSame('Penerbangan dibatalkan maskapai', $trip->cancel_reason);
    }

    public function test_cancel_refused_when_goods_already_purchased(): void
    {
        $trip = Trip::factory()->for($this->seller, 'seller')->status(TripStatus::Shopping)->create();
        Order::factory()->for($trip)->status(OrderStatus::Purchased)->create(['seller_id' => $this->seller->id]);

        $this->actingAs($this->seller)->post("/seller/trips/{$trip->id}/cancel", ['reason' => 'Batal saja ya'])
            ->assertSessionHas('error');

        $this->assertSame(TripStatus::Shopping, $trip->fresh()->status);
    }

    public function test_other_seller_cannot_change_status(): void
    {
        $trip = Trip::factory()->open()->create();

        $this->actingAs($this->seller)->post("/seller/trips/{$trip->id}/close")->assertForbidden();
    }

    public function test_admin_hides_and_unhides_trip_with_audit_log(): void
    {
        $admin = User::factory()->admin()->create();
        $trip = Trip::factory()->open()->create();

        $this->actingAs($admin)->post("/admin/trips/{$trip->id}/hide", ['reason' => 'Barang terlarang'])->assertRedirect();
        $trip->refresh();
        $this->assertSame(TripStatus::Hidden, $trip->status);
        $this->assertSame(TripStatus::Open, $trip->status_before_hidden);

        $this->actingAs($admin)->post("/admin/trips/{$trip->id}/unhide")->assertRedirect();
        $this->assertSame(TripStatus::Open, $trip->fresh()->status);

        $this->assertSame(2, AuditLog::whereIn('action', ['trip.hidden', 'trip.unhidden'])->count());
    }
}
