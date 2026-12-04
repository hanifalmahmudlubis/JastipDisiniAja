<?php

namespace Tests\Feature\Buyer;

use App\Enums\TripStatus;
use App\Exceptions\DomainRuleException;
use App\Livewire\AddToCart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Trip;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    private CartService $cart;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cart = app(CartService::class);
    }

    public function test_adding_same_product_and_variant_sums_quantity(): void
    {
        $buyer = User::factory()->create();
        $product = Product::factory()->for(Trip::factory()->open())->create(['variants' => 'S, M']);

        $this->cart->add($buyer, $product, 1, 'M');
        $this->cart->add($buyer, $product, 2, 'M');
        $this->cart->add($buyer, $product, 1, 'S');

        $this->assertSame(3, CartItem::where('variant', 'M')->sole()->qty);
        $this->assertSame(2, $buyer->cartItems()->count());
    }

    public function test_cannot_add_product_from_own_trip(): void
    {
        $trip = Trip::factory()->open()->create();
        $product = Product::factory()->for($trip)->create();

        $this->expectException(DomainRuleException::class);
        $this->cart->add($trip->seller, $product, 1);
    }

    public function test_unknown_variant_rejected(): void
    {
        $product = Product::factory()->for(Trip::factory()->open())->create(['variants' => 'S, M']);

        $this->expectException(DomainRuleException::class);
        $this->cart->add(User::factory()->create(), $product, 1, 'XXL');
    }

    public function test_variant_required_when_product_has_variants(): void
    {
        $product = Product::factory()->for(Trip::factory()->open())->create(['variants' => 'S, M']);

        $this->expectException(DomainRuleException::class);
        $this->cart->add(User::factory()->create(), $product, 1);
    }

    public function test_quantity_above_remaining_quota_rejected(): void
    {
        $product = Product::factory()->for(Trip::factory()->open())->quota(5, 4)->create();

        $this->expectException(DomainRuleException::class);
        $this->cart->add(User::factory()->create(), $product, 2);
    }

    public function test_cannot_add_to_closed_trip(): void
    {
        $product = Product::factory()->for(Trip::factory()->status(TripStatus::Closed))->create();

        $this->expectException(DomainRuleException::class);
        $this->cart->add(User::factory()->create(), $product, 1);
    }

    public function test_items_grouped_per_trip_and_issues_detected(): void
    {
        $buyer = User::factory()->create();
        $tripA = Trip::factory()->open()->create();
        $tripB = Trip::factory()->open()->create();
        $this->cart->add($buyer, Product::factory()->for($tripA)->create(), 1);
        $this->cart->add($buyer, Product::factory()->for($tripB)->create(), 1);

        $this->assertCount(2, $this->cart->groupedByTrip($buyer));

        $tripB->forceFill(['status' => TripStatus::Closed])->save();
        $this->assertNotEmpty($this->cart->issues($buyer, $tripB->fresh()));
        $this->assertEmpty($this->cart->issues($buyer, $tripA));
    }

    public function test_updating_item_of_deleted_product_gives_friendly_error(): void
    {
        $buyer = User::factory()->create();
        $product = Product::factory()->for(Trip::factory()->open())->create();
        $item = $this->cart->add($buyer, $product, 1);
        $product->delete();

        $this->expectException(DomainRuleException::class);
        $this->cart->update($item->fresh(), 2);
    }

    public function test_add_to_cart_component_for_guest_redirects_to_login(): void
    {
        $product = Product::factory()->for(Trip::factory()->open())->create();

        Livewire::test(AddToCart::class, ['product' => $product])
            ->call('add')
            ->assertRedirect(route('login'));
    }

    public function test_add_to_cart_component_adds_and_dispatches_event(): void
    {
        $buyer = User::factory()->create();
        $product = Product::factory()->for(Trip::factory()->open())->create();

        Livewire::actingAs($buyer)->test(AddToCart::class, ['product' => $product])
            ->set('qty', 2)
            ->call('add')
            ->assertDispatched('cart-updated')
            ->assertDispatched('toast');

        $this->assertSame(2, $buyer->cartItems()->sole()->qty);
    }

    public function test_cart_page_lists_items(): void
    {
        $buyer = User::factory()->create();
        $product = Product::factory()->for(Trip::factory()->open())->create(['name' => 'Bolu Meranti']);
        $this->cart->add($buyer, $product, 1);

        $this->actingAs($buyer)->get('/cart')->assertOk()->assertSee('Bolu Meranti')->assertSee('Checkout');
    }
}
