<?php

namespace Tests\Feature\Auth;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Exceptions\DomainRuleException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\Trip;
use App\Models\User;
use App\Services\CartService;
use App\Services\PaymentProofService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Revisi 4 Des 2026: hanya pembeli yang memesan; menu & akses dibatasi per role. */
class RoleSeparationTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_and_admin_cannot_use_buyer_pages(): void
    {
        $trip = Trip::factory()->open()->create();

        foreach ([User::factory()->seller()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user);
            $this->get('/cart')->assertForbidden();
            $this->get('/orders')->assertForbidden();
            $this->get("/checkout/{$trip->id}")->assertForbidden();
            $this->post("/checkout/{$trip->id}", ['fulfillment_method' => 'pickup'])->assertForbidden();
            $this->get('/me/addresses')->assertForbidden();
            $this->post('/chat/start', ['seller_id' => $trip->seller_id])->assertForbidden();
        }
    }

    public function test_cart_service_refuses_non_buyers_even_without_routes(): void
    {
        $product = Product::factory()->for(Trip::factory()->open())->create();

        foreach ([User::factory()->seller()->create(), User::factory()->admin()->create()] as $user) {
            try {
                app(CartService::class)->add($user, $product, 1);
                $this->fail('Non-pembeli seharusnya ditolak');
            } catch (DomainRuleException $e) {
                $this->assertStringContainsString('tidak bisa memesan', $e->getMessage());
            }
        }
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_dashboard_redirects_each_role_home(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertRedirect('/orders');
        $this->actingAs(User::factory()->seller()->create())->get('/dashboard')->assertRedirect('/seller');
        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertRedirect('/admin');
    }

    public function test_menus_match_role(): void
    {
        $this->actingAs(User::factory()->create())->get('/trips')
            ->assertSee('Pesanan Saya')->assertSee('Jadi jastiper')->assertDontSee('Buat Jastip');

        $this->actingAs(User::factory()->seller()->create())->get('/trips')
            ->assertSee('Pesanan Masuk')->assertSee('Jastip Saya')->assertDontSee('Pesanan Saya')->assertDontSee('Keranjang');

        $this->actingAs(User::factory()->admin()->create())->get('/trips')
            ->assertSee('Panel Admin')->assertDontSee('Pesanan Saya')->assertDontSee('Buat Jastip');
    }

    public function test_trip_page_hides_buy_actions_from_seller(): void
    {
        $trip = Trip::factory()->open()->create();
        Product::factory()->for($trip)->create();

        $this->actingAs(User::factory()->seller()->create())->get("/trips/{$trip->id}")
            ->assertOk()->assertDontSee('wire:target="add"', false);
    }

    public function test_seller_is_notified_of_payment_proof_without_queue_worker(): void
    {
        Storage::fake('local');
        config(['queue.default' => 'database']); // seperti di dev: tanpa queue:work
        $order = Order::factory()->status(OrderStatus::PendingPayment)->create();
        Payment::query()->forceCreate(['order_id' => $order->id, 'type' => 'payment', 'amount' => $order->grand_total, 'status' => PaymentStatus::Waiting, 'provider' => 'manual']);

        app(PaymentProofService::class)->upload($order, $order->buyer, UploadedFile::fake()->image('tf.jpg'));

        $this->assertSame(OrderStatus::WaitingVerification, $order->fresh()->status);
        $this->assertGreaterThan(0, $order->seller->notifications()->count(), 'Notifikasi in-app harus tersimpan langsung');
    }

    public function test_registering_as_seller_needs_admin_approval(): void
    {
        $this->post('/register', [
            'account_type' => 'seller', 'name' => 'Calon Jastiper', 'email' => 'calon@contoh.id', 'phone' => '081234567890',
            'password' => 'rahasia-123', 'password_confirmation' => 'rahasia-123',
        ])->assertRedirect('/seller/apply');

        $user = User::query()->where('email', 'calon@contoh.id')->sole();
        $this->assertSame(UserRole::Buyer, $user->role); // belum penjual sebelum di-ACC admin
        $this->get('/seller/apply')->assertOk()->assertSee('admin akan meninjaunya');
        $this->get('/seller')->assertForbidden();
    }

    public function test_pending_or_rejected_applicant_cannot_open_seller_area(): void
    {
        foreach (['pending', 'rejected'] as $state) {
            $profile = SellerProfile::factory()->create(['verification_status' => $state]);
            $this->actingAs($profile->user)->get('/seller')->assertForbidden();
            $this->get('/seller/trips/create')->assertForbidden();
        }
    }
}
