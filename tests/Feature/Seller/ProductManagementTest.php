<?php

namespace Tests\Feature\Seller;

use App\Enums\ProductStatus;
use App\Models\BannedWord;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;

    private Trip $trip;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seller = User::factory()->seller()->create();
        $this->trip = Trip::factory()->for($this->seller, 'seller')->create();
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'category_id' => Category::factory()->create()->id,
            'name' => 'Brownies Amanda',
            'description' => 'Rasa original, 1 kotak.',
            'estimated_price' => 85000,
            'jastip_fee' => 10000,
            'quota' => 10,
            'weight_gram' => 600,
            'variants' => 'Original, Keju',
            'note' => 'Harga bisa berubah mengikuti toko',
        ], $override);
    }

    public function test_seller_adds_active_product_with_photos(): void
    {
        $this->actingAs($this->seller)->post("/seller/trips/{$this->trip->id}/products", $this->payload([
            'images' => [UploadedFile::fake()->image('a.jpg', 800, 800), UploadedFile::fake()->image('b.jpg', 800, 800)],
        ]))->assertRedirect("/seller/trips/{$this->trip->id}");

        $product = Product::sole();
        $this->assertSame(ProductStatus::Active, $product->status);
        $this->assertSame($this->trip->id, $product->trip_id);
        $this->assertSame(2, $product->images()->count());
        Storage::disk('public')->assertExists($product->images->first()->path);
    }

    public function test_restricted_category_product_is_held(): void
    {
        $category = Category::factory()->restricted()->create(['name' => 'Obat Keras']);

        $this->actingAs($this->seller)->post("/seller/trips/{$this->trip->id}/products", $this->payload(['category_id' => $category->id]));

        $product = Product::sole();
        $this->assertSame(ProductStatus::Held, $product->status);
        $this->assertStringContainsString('Obat Keras', $product->held_reason);
    }

    public function test_banned_word_in_name_holds_product(): void
    {
        BannedWord::create(['word' => 'airsoft gun']);

        $this->actingAs($this->seller)->post("/seller/trips/{$this->trip->id}/products", $this->payload(['name' => 'Airsoft Gun replika']));

        $this->assertSame(ProductStatus::Held, Product::sole()->status);
    }

    public function test_more_than_five_photos_is_rejected(): void
    {
        $images = array_map(fn ($i) => UploadedFile::fake()->image("{$i}.jpg"), range(1, 6));

        $this->actingAs($this->seller)->post("/seller/trips/{$this->trip->id}/products", $this->payload(['images' => $images]))
            ->assertSessionHasErrors('images');
    }

    public function test_price_must_be_whole_rupiah(): void
    {
        $this->actingAs($this->seller)->post("/seller/trips/{$this->trip->id}/products", $this->payload(['estimated_price' => '12.5']))
            ->assertSessionHasErrors('estimated_price');
        $this->actingAs($this->seller)->post("/seller/trips/{$this->trip->id}/products", $this->payload(['jastip_fee' => -1]))
            ->assertSessionHasErrors('jastip_fee');
    }

    public function test_other_seller_cannot_manage_products(): void
    {
        $product = Product::factory()->for($this->trip)->create();
        $other = User::factory()->seller()->create();

        $this->actingAs($other)->post("/seller/trips/{$this->trip->id}/products", $this->payload())->assertForbidden();
        $this->actingAs($other)->put("/seller/trips/{$this->trip->id}/products/{$product->id}", $this->payload())->assertForbidden();
        $this->actingAs($other)->delete("/seller/trips/{$this->trip->id}/products/{$product->id}")->assertForbidden();
    }

    public function test_product_from_other_trip_is_not_found_via_this_trip(): void
    {
        $foreign = Product::factory()->create();

        $this->actingAs($this->seller)->get("/seller/trips/{$this->trip->id}/products/{$foreign->id}/edit")->assertNotFound();
    }

    public function test_ordered_product_is_hidden_not_deleted(): void
    {
        $product = Product::factory()->for($this->trip)->create();
        $order = Order::factory()->for($this->trip)->create(['seller_id' => $this->seller->id]);
        OrderItem::factory()->for($order)->create(['product_id' => $product->id]);

        $this->actingAs($this->seller)->delete("/seller/trips/{$this->trip->id}/products/{$product->id}")->assertRedirect();

        $this->assertNotSoftDeleted($product);
        $this->assertSame(ProductStatus::Hidden, $product->fresh()->status);
    }

    public function test_unordered_product_is_soft_deleted_with_photos_kept_until_purge(): void
    {
        $product = Product::factory()->for($this->trip)->create();

        $this->actingAs($this->seller)->delete("/seller/trips/{$this->trip->id}/products/{$product->id}");

        $this->assertSoftDeleted($product);
    }

    public function test_editing_held_product_with_clean_content_reactivates(): void
    {
        $category = Category::factory()->restricted()->create();
        $product = Product::factory()->for($this->trip)->create(['category_id' => $category->id, 'status' => ProductStatus::Held, 'held_reason' => 'x']);

        $this->actingAs($this->seller)->put("/seller/trips/{$this->trip->id}/products/{$product->id}", $this->payload());

        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
        $this->assertNull($product->fresh()->held_reason);
    }
}
