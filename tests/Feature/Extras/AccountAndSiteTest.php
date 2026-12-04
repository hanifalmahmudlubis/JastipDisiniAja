<?php

namespace Tests\Feature\Extras;

use App\Enums\OrderStatus;
use App\Enums\TripStatus;
use App\Models\Address;
use App\Models\Order;
use App\Models\Report;
use App\Models\Setting;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\ReportHandledNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Hapus akun (UU PDP), halaman legal, email notifikasi, bagikan & peta. */
class AccountAndSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_with_active_order_cannot_be_deleted(): void
    {
        $order = Order::factory()->status(OrderStatus::Paid)->create();
        $buyer = $order->buyer;
        $buyer->forceFill(['password' => 'rahasia-123'])->save();

        $this->actingAs($buyer)->delete('/profile', ['password' => 'rahasia-123'])->assertSessionHas('error');

        $this->assertNotSoftDeleted($buyer);
        $this->assertNotSame('Pengguna dihapus', $buyer->fresh()->name);
    }

    public function test_wrong_password_keeps_account(): void
    {
        $user = User::factory()->create(['password' => 'rahasia-123']);

        $this->actingAs($user)->delete('/profile', ['password' => 'salah'])->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->assertNotSoftDeleted($user);
    }

    public function test_delete_account_anonymizes_personal_data(): void
    {
        Storage::fake('local');
        $seller = User::factory()->seller()->create(['password' => 'rahasia-123', 'phone' => '081234567890', 'bio' => 'Halo']);
        Storage::disk('local')->put('seller-docs/selfie.jpg', 'x');
        $seller->sellerProfile->forceFill(['selfie_path' => 'seller-docs/selfie.jpg'])->save();
        Address::factory()->create(['user_id' => $seller->id]);
        $trip = Trip::factory()->open()->create(['seller_id' => $seller->id]);
        $done = Order::factory()->status(OrderStatus::Completed)->create(['seller_id' => $seller->id]);
        $email = $seller->email;

        $this->actingAs($seller)->delete('/profile', ['password' => 'rahasia-123'])->assertRedirect('/');
        $this->assertGuest();

        $deleted = User::withTrashed()->find($seller->id);
        $this->assertSoftDeleted($deleted);
        $this->assertSame('Pengguna dihapus', $deleted->name);
        $this->assertNotSame($email, $deleted->email);
        $this->assertNull($deleted->phone);
        $this->assertNull($deleted->bio);
        $this->assertNotNull($deleted->anonymized_at);
        $this->assertDatabaseMissing('addresses', ['user_id' => $seller->id]);
        $this->assertSame('-', $deleted->sellerProfile->bank_account_no);
        $this->assertNull($deleted->sellerProfile->selfie_path);
        Storage::disk('local')->assertMissing('seller-docs/selfie.jpg');
        $this->assertSame(TripStatus::Cancelled, $trip->fresh()->status);
        $this->assertModelExists($done); // riwayat pesanan tetap

        // Email lama tidak bisa dipakai login lagi.
        $this->post('/login', ['email' => $email, 'password' => 'rahasia-123'])->assertSessionHasErrors('email');
    }

    public function test_legal_pages_are_public(): void
    {
        $this->get('/syarat-ketentuan')->assertOk()->assertSee('Syarat');
        $this->get('/kebijakan-privasi')->assertOk()->assertSee('Pelindungan Data Pribadi');
        $this->get('/register')->assertSee('Kebijakan Privasi');
    }

    public function test_mail_channel_follows_setting(): void
    {
        $user = User::factory()->create();
        $notification = new ReportHandledNotification(new Report);

        $this->assertNotContains('mail', $notification->via($user));
        Setting::put('mail_notifications', 1);
        $this->assertContains('mail', $notification->via($user));

        $user->forceFill(['email' => 'deleted-1-abc@deleted.invalid'])->save();
        $this->assertNotContains('mail', $notification->via($user));
    }

    public function test_trip_page_has_share_button_and_map_link(): void
    {
        $trip = Trip::factory()->open()->withPickup()->create();
        $trip->pickupPoints()->first()->forceFill(['latitude' => -6.2, 'longitude' => 106.8])->save();

        $this->get("/trips/{$trip->id}")->assertOk()->assertSee('Bagikan')
            ->assertSee('openstreetmap.org/?mlat=-6.2', false);
    }
}
