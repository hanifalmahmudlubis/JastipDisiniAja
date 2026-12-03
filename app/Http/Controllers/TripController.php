<?php

namespace App\Http\Controllers;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\City;
use App\Models\Product;
use App\Models\Trip;
use App\Services\TripCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Halaman publik trip (PRD §8 Publik).
 */
class TripController extends Controller
{
    public function index(Request $request, TripCatalog $catalog): View
    {
        $filters = $request->validate([
            'city' => ['nullable', 'integer'],
            'date' => ['nullable', 'date'],
            'category' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:80'],
            'sort' => ['nullable', 'in:'.implode(',', array_keys(TripCatalog::SORTS))],
        ]);

        return view('trips.index', [
            'trips' => $catalog->search($filters),
            'filters' => $filters,
            'cities' => City::query()->orderBy('name')->pluck('name', 'id'),
            'categories' => Category::query()->where('is_restricted', false)->orderBy('name')->pluck('name', 'id'),
            'sorts' => TripCatalog::SORTS,
        ]);
    }

    public function show(Request $request, Trip $trip): View
    {
        // Trip yang tidak boleh dilihat dianggap tidak ada (404), bukan 403, agar tidak membocorkan keberadaannya.
        abort_unless(Gate::forUser($request->user())->allows('view', $trip), 404);

        $trip->load(['originCity', 'destinationCity', 'pickupPoints.city', 'seller.sellerProfile']);

        return view('trips.show', [
            'trip' => $trip,
            'products' => $trip->products()->visibleToPublic()->with('images')->orderBy('id')->get(),
        ]);
    }

    public function product(Request $request, Trip $trip, Product $product): View
    {
        abort_unless(Gate::forUser($request->user())->allows('view', $trip), 404);
        abort_unless(
            $product->trip_id === $trip->id
            && ($product->status === ProductStatus::Active)
            && (! $product->is_custom || $product->custom_for_user_id === $request->user()?->id),
            404
        );

        return view('trips.product', [
            'trip' => $trip->load(['originCity', 'destinationCity', 'seller.sellerProfile']),
            'product' => $product->load(['images', 'category']),
        ]);
    }
}
