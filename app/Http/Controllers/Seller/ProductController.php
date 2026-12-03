<?php

namespace App\Http\Controllers\Seller;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Trip;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Produk di dalam trip: /seller/trips/{trip}/products — binding di-scope ke trip (produk trip lain → 404).
 */
class ProductController extends Controller
{
    public function __construct(private ProductService $products) {}

    public function create(Trip $trip): View
    {
        Gate::authorize('create', [Product::class, $trip]);

        return view('seller.products.form', $this->formData($trip, new Product(['quota' => 10, 'jastip_fee' => 10000])));
    }

    public function store(ProductRequest $request, Trip $trip): RedirectResponse
    {
        Gate::authorize('create', [Product::class, $trip]);

        $product = $this->products->create($trip, $request->productData(), $request->file('images', []));

        return redirect()->route('seller.trips.show', $trip)->with(
            $product->status === ProductStatus::Held ? 'info' : 'success',
            $product->status === ProductStatus::Held
                ? "Produk disimpan tapi ditahan untuk ditinjau admin: {$product->held_reason}"
                : 'Produk ditambahkan.'
        );
    }

    public function edit(Trip $trip, Product $product): View
    {
        Gate::authorize('update', $product);

        return view('seller.products.form', $this->formData($trip, $product->load('images')));
    }

    public function update(ProductRequest $request, Trip $trip, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $this->products->update(
            $product,
            $request->productData(),
            $request->file('images', []),
            array_map('intval', (array) $request->validated('remove_image_ids', [])),
        );

        return redirect()->route('seller.trips.show', $trip)->with('success', 'Produk diperbarui.');
    }

    public function destroy(Trip $trip, Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);
        $this->products->delete($product);

        return redirect()->route('seller.trips.show', $trip)->with('success', 'Produk dihapus dari trip.');
    }

    private function formData(Trip $trip, Product $product): array
    {
        return [
            'trip' => $trip,
            'product' => $product,
            'categories' => Category::query()->orderBy('is_restricted')->orderBy('name')->get(),
        ];
    }
}
