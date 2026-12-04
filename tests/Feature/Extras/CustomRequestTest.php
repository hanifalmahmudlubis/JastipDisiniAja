<?php

namespace Tests\Feature\Extras;

use App\Enums\CustomRequestStatus;
use App\Enums\TripStatus;
use App\Models\Category;
use App\Models\CustomRequest;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\CustomRequestAnsweredNotification;
use App\Notifications\CustomRequestReceivedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CustomRequestTest extends TestCase
{
    use RefreshDatabase;

    private Trip $trip;

    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->trip = Trip::factory()->open()->create();
        $this->buyer = User::factory()->create();
    }

    private function submit(array $overrides = []): CustomRequest
    {
        $this->actingAs($this->buyer)->post("/trips/{$this->trip->id}/custom-requests", array_merge([
            'name' => 'Bolu susu pandan', 'qty' => 2, 'reference_url' => 'https://contoh.id/bolu',
        ], $overrides))->assertSessionHas('success');

        return CustomRequest::query()->latest('id')->firstOrFail();
    }

    public function test_buyer_submits_request_and_seller_is_notified(): void
    {
        $request = $this->submit();

        $this->assertSame(CustomRequestStatus::Pending, $request->status);
        $this->assertSame($this->buyer->id, $request->buyer_id);
        Notification::assertSentTo($this->trip->seller, CustomRequestReceivedNotification::class);
        $this->get('/custom-requests')->assertOk()->assertSee('Bolu susu pandan');
    }

    public function test_submit_rules(): void
    {
        $this->actingAs($this->trip->seller)->post("/trips/{$this->trip->id}/custom-requests", ['name' => 'Punya sendiri', 'qty' => 1])
            ->assertSessionHas('error');

        $this->actingAs($this->buyer)->post("/trips/{$this->trip->id}/custom-requests", ['name' => '', 'qty' => 0, 'reference_url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors(['name', 'qty', 'reference_url']);

        $this->trip->forceFill(['status' => TripStatus::Closed])->save();
        $this->post("/trips/{$this->trip->id}/custom-requests", ['name' => 'Telat', 'qty' => 1])->assertSessionHas('error');
        $this->assertDatabaseCount('custom_requests', 0);
    }

    public function test_pending_limit_per_trip(): void
    {
        foreach (range(1, 5) as $i) {
            $this->submit(['name' => "Barang {$i}"]);
        }

        $this->post("/trips/{$this->trip->id}/custom-requests", ['name' => 'Barang 6', 'qty' => 1])->assertSessionHas('error');
        $this->assertDatabaseCount('custom_requests', 5);
    }

    public function test_seller_quote_creates_private_product_in_buyer_cart(): void
    {
        $request = $this->submit();
        $category = Category::factory()->create();

        $this->actingAs($this->trip->seller)->get('/seller/custom-requests')->assertOk()->assertSee('Bolu susu pandan');
        $this->post("/seller/custom-requests/{$request->id}/quote", ['estimated_price' => 45000, 'jastip_fee' => 5000, 'category_id' => $category->id])
            ->assertSessionHas('success');

        $request->refresh();
        $this->assertSame(CustomRequestStatus::Accepted, $request->status);
        $product = $request->product;
        $this->assertTrue($product->is_custom);
        $this->assertSame($this->buyer->id, $product->custom_for_user_id);
        $this->assertSame(2, $product->quota);
        $this->assertDatabaseHas('cart_items', ['user_id' => $this->buyer->id, 'product_id' => $product->id, 'qty' => 2]);
        Notification::assertSentTo($this->buyer, CustomRequestAnsweredNotification::class);

        // Produk custom tidak tampil untuk orang lain.
        $this->actingAs(User::factory()->create())->get("/trips/{$this->trip->id}/products/{$product->id}")->assertNotFound();
        $this->actingAs($this->buyer)->get("/trips/{$this->trip->id}/products/{$product->id}")->assertOk();

        // Tidak bisa dijawab dua kali.
        $this->actingAs($this->trip->seller)->post("/seller/custom-requests/{$request->id}/quote", ['estimated_price' => 1000, 'jastip_fee' => 0, 'category_id' => $category->id])
            ->assertSessionHas('error');
    }

    public function test_quote_validation_and_other_seller_forbidden(): void
    {
        $request = $this->submit();

        $this->actingAs(User::factory()->seller()->create())
            ->post("/seller/custom-requests/{$request->id}/quote", ['estimated_price' => 45000, 'jastip_fee' => 5000, 'category_id' => Category::factory()->create()->id])
            ->assertForbidden();

        $this->actingAs($this->trip->seller)->post("/seller/custom-requests/{$request->id}/quote", ['estimated_price' => 10, 'jastip_fee' => -1, 'category_id' => 999])
            ->assertSessionHasErrors(['estimated_price', 'jastip_fee', 'category_id']);
        $this->assertSame(CustomRequestStatus::Pending, $request->fresh()->status);
    }

    public function test_seller_rejects_and_buyer_cancels(): void
    {
        $first = $this->submit(['name' => 'Kue langka']);
        $second = $this->submit(['name' => 'Kopi bubuk']);

        $this->actingAs($this->trip->seller)->post("/seller/custom-requests/{$first->id}/reject", ['reason' => 'Toko tutup selama libur'])->assertSessionHas('success');
        $this->assertSame(CustomRequestStatus::Rejected, $first->fresh()->status);

        $this->actingAs(User::factory()->create())->post("/custom-requests/{$second->id}/cancel")->assertForbidden();
        $this->actingAs($this->buyer)->post("/custom-requests/{$second->id}/cancel")->assertSessionHas('success');
        $this->assertSame(CustomRequestStatus::Cancelled, $second->fresh()->status);
    }
}
