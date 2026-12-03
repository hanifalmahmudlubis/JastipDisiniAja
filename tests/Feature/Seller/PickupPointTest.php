<?php

namespace Tests\Feature\Seller;

use App\Models\City;
use App\Models\PickupPoint;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PickupPointTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_creates_pickup_point(): void
    {
        $seller = User::factory()->seller()->create();

        $this->actingAs($seller)->post('/seller/pickup-points', [
            'name' => 'Rumah Rina',
            'address' => 'Jl. Setia Budi No. 10',
            'city_id' => City::factory()->create()->id,
            'landmark_note' => 'Pagar hijau',
            'opening_hours' => 'Sen–Sab 09.00–17.00',
        ])->assertRedirect('/seller/pickup-points');

        $this->assertSame($seller->id, PickupPoint::sole()->seller_id);
    }

    public function test_used_pickup_point_is_deactivated_not_deleted(): void
    {
        $seller = User::factory()->seller()->create();
        $point = PickupPoint::factory()->for($seller, 'seller')->create();
        $trip = Trip::factory()->for($seller, 'seller')->create();
        $trip->pickupPoints()->attach($point);

        $this->actingAs($seller)->delete("/seller/pickup-points/{$point->id}")->assertRedirect('/seller/pickup-points');

        $this->assertDatabaseHas('pickup_points', ['id' => $point->id, 'is_active' => false]);
    }

    public function test_unused_pickup_point_is_deleted(): void
    {
        $seller = User::factory()->seller()->create();
        $point = PickupPoint::factory()->for($seller, 'seller')->create();

        $this->actingAs($seller)->delete("/seller/pickup-points/{$point->id}");

        $this->assertDatabaseMissing('pickup_points', ['id' => $point->id]);
    }

    public function test_other_seller_cannot_touch_pickup_point(): void
    {
        $point = PickupPoint::factory()->create();

        $this->actingAs(User::factory()->seller()->create())
            ->delete("/seller/pickup-points/{$point->id}")->assertForbidden();
    }

    public function test_unknown_role_in_middleware_fails_closed(): void
    {
        Route::middleware(['web', 'auth', 'role:sellr'])->get('/_typo', fn () => 'ok');

        $this->actingAs(User::factory()->seller()->create())->get('/_typo')->assertForbidden();
    }
}
