<?php

namespace Tests\Feature\Seller;

use App\Enums\TripStatus;
use App\Models\City;
use App\Models\Order;
use App\Models\PickupPoint;
use App\Models\Trip;
use App\Models\User;
use App\Support\Format;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TripManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seller = User::factory()->seller()->create();
    }

    private function payload(array $override = []): array
    {
        $depart = now()->addDays(10)->startOfDay();

        return array_merge([
            'title' => 'Jastip Bandung — FO & oleh-oleh',
            'origin_city_id' => City::factory()->create()->id,
            'destination_city_id' => City::factory()->create()->id,
            'depart_date' => $depart->toDateString(),
            'return_date' => $depart->copy()->addDays(4)->toDateString(),
            'close_order_at' => $depart->copy()->subDay()->setTime(20, 0)->format('Y-m-d\TH:i'),
            'estimated_arrival_date' => $depart->copy()->addDays(7)->toDateString(),
            'shipping_methods' => ['courier'],
            'fee_policy' => 'Fee 10%, min Rp10.000/item',
            'description' => 'Belanja di Factory Outlet Dago dan oleh-oleh khas.',
        ], $override);
    }

    public function test_seller_creates_trip_as_draft_with_cover(): void
    {
        $this->actingAs($this->seller)
            ->post('/seller/trips', $this->payload(['cover' => UploadedFile::fake()->image('cover.jpg', 1200, 675)]))
            ->assertRedirect();

        $trip = Trip::sole();
        $this->assertSame(TripStatus::Draft, $trip->status);
        $this->assertSame($this->seller->id, $trip->seller_id);
        Storage::disk('public')->assertExists($trip->cover_path);
    }

    public function test_close_order_time_is_interpreted_as_jakarta_time(): void
    {
        $this->actingAs($this->seller)->post('/seller/trips', $this->payload([
            'close_order_at' => now()->addDays(9)->setTime(20, 0)->format('Y-m-d\TH:i'),
        ]));

        // 20:00 WIB = 13:00 UTC
        $this->assertSame('13:00', Trip::sole()->close_order_at->format('H:i'));
    }

    public function test_return_date_before_depart_is_rejected(): void
    {
        $this->actingAs($this->seller)
            ->post('/seller/trips', $this->payload(['return_date' => now()->addDays(2)->toDateString()]))
            ->assertSessionHasErrors('return_date');
    }

    public function test_close_order_must_be_in_future_and_not_after_departure(): void
    {
        $this->actingAs($this->seller)
            ->post('/seller/trips', $this->payload(['close_order_at' => now()->subHour()->format('Y-m-d\TH:i')]))
            ->assertSessionHasErrors('close_order_at');

        $this->actingAs($this->seller)
            ->post('/seller/trips', $this->payload(['close_order_at' => now()->addDays(12)->format('Y-m-d\TH:i')]))
            ->assertSessionHasErrors('close_order_at');
    }

    public function test_pickup_method_requires_own_pickup_point(): void
    {
        $this->actingAs($this->seller)
            ->post('/seller/trips', $this->payload(['shipping_methods' => ['pickup']]))
            ->assertSessionHasErrors('pickup_point_ids');

        $foreign = PickupPoint::factory()->create();
        $this->actingAs($this->seller)
            ->post('/seller/trips', $this->payload(['shipping_methods' => ['pickup'], 'pickup_point_ids' => [$foreign->id]]))
            ->assertSessionHasErrors('pickup_point_ids.0');

        $own = PickupPoint::factory()->for($this->seller, 'seller')->create();
        $this->actingAs($this->seller)
            ->post('/seller/trips', $this->payload(['shipping_methods' => ['pickup'], 'pickup_point_ids' => [$own->id]]))
            ->assertSessionHasNoErrors();
        $this->assertTrue(Trip::sole()->pickupPoints->contains($own));
    }

    public function test_other_seller_cannot_edit_or_delete_trip(): void
    {
        $trip = Trip::factory()->create();

        $this->actingAs($this->seller)->get("/seller/trips/{$trip->id}/edit")->assertForbidden();
        $this->actingAs($this->seller)->put("/seller/trips/{$trip->id}", $this->payload())->assertForbidden();
        $this->actingAs($this->seller)->delete("/seller/trips/{$trip->id}")->assertForbidden();
        $this->assertNotSoftDeleted($trip);
    }

    public function test_seller_list_only_shows_own_trips(): void
    {
        Trip::factory()->create(['title' => 'Trip Orang Lain']);
        Trip::factory()->for($this->seller, 'seller')->create(['title' => 'Trip Saya Sendiri']);

        $this->actingAs($this->seller)->get('/seller/trips')
            ->assertOk()->assertSee('Trip Saya Sendiri')->assertDontSee('Trip Orang Lain');
    }

    public function test_trip_without_orders_can_be_deleted(): void
    {
        $trip = Trip::factory()->for($this->seller, 'seller')->create();

        $this->actingAs($this->seller)->delete("/seller/trips/{$trip->id}")->assertRedirect('/seller/trips');

        $this->assertSoftDeleted($trip);
    }

    public function test_trip_with_orders_cannot_be_deleted(): void
    {
        $trip = Trip::factory()->for($this->seller, 'seller')->open()->create();
        Order::factory()->for($trip)->create(['seller_id' => $this->seller->id]);

        $this->actingAs($this->seller)->from("/seller/trips/{$trip->id}")
            ->delete("/seller/trips/{$trip->id}")
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted($trip);
    }

    public function test_trip_with_orders_locks_route_and_dates(): void
    {
        $trip = Trip::factory()->for($this->seller, 'seller')->open()->create();
        Order::factory()->for($trip)->create(['seller_id' => $this->seller->id]);
        $originalDestination = $trip->destination_city_id;

        // Kota tujuan dicoba diganti; waktu tutup dikirim sama dengan yang tersimpan (deterministik).
        $this->actingAs($this->seller)->put("/seller/trips/{$trip->id}", $this->payload([
            'description' => 'Deskripsi baru yang lebih lengkap.',
            'close_order_at' => Format::toLocal($trip->close_order_at)->format('Y-m-d\TH:i'),
        ]))->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('info');

        $trip->refresh();
        $this->assertSame('Deskripsi baru yang lebih lengkap.', $trip->description);
        $this->assertSame($originalDestination, $trip->destination_city_id);
    }

    public function test_closed_trip_with_orders_can_still_edit_description(): void
    {
        $point = PickupPoint::factory()->for($this->seller, 'seller')->create();
        $trip = Trip::factory()->for($this->seller, 'seller')->status(TripStatus::Shopping)->create([
            'depart_date' => now()->subDays(2)->toDateString(),
            'return_date' => now()->addDays(2)->toDateString(),
            'close_order_at' => now()->subDays(3),
            'estimated_arrival_date' => now()->addDays(5)->toDateString(),
            'shipping_methods' => ['courier', 'pickup'],
        ]);
        $trip->pickupPoints()->attach($point);
        Order::factory()->for($trip)->create(['seller_id' => $this->seller->id]);
        $point->update(['is_active' => false]); // titik dinonaktifkan setelah dipakai

        // Form terkunci mengirim ulang nilai lama apa adanya.
        $this->actingAs($this->seller)->put("/seller/trips/{$trip->id}", [
            'title' => $trip->title,
            'origin_city_id' => $trip->origin_city_id,
            'destination_city_id' => $trip->destination_city_id,
            'depart_date' => $trip->depart_date->toDateString(),
            'return_date' => $trip->return_date->toDateString(),
            'close_order_at' => Format::toLocal($trip->close_order_at)->format('Y-m-d\TH:i'),
            'estimated_arrival_date' => $trip->estimated_arrival_date->toDateString(),
            'shipping_methods' => ['courier', 'pickup'],
            'pickup_point_ids' => [$point->id],
            'fee_policy' => $trip->fee_policy,
            'description' => 'Update: barang sudah dibeli sebagian.',
        ])->assertSessionHasNoErrors()->assertSessionMissing('info');

        $this->assertSame('Update: barang sudah dibeli sebagian.', $trip->fresh()->description);
    }

    public function test_unverified_user_cannot_access_trip_management(): void
    {
        $this->actingAs(User::factory()->create())->get('/seller/trips')->assertForbidden();
    }
}
