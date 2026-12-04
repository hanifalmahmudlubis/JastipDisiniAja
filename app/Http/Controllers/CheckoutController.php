<?php

namespace App\Http\Controllers;

use App\Enums\FulfillmentMethod;
use App\Enums\ShippingMethod;
use App\Http\Requests\CheckoutRequest;
use App\Models\Address;
use App\Models\PickupPoint;
use App\Models\Trip;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function show(Request $request, Trip $trip, CartService $cart): View|RedirectResponse
    {
        $buyer = $request->user();
        abort_if($buyer->id === $trip->seller_id, 403, 'Kamu tidak bisa memesan dari trip milikmu sendiri.');

        $group = $cart->groupedByTrip($buyer)->firstWhere('trip.id', $trip->id);
        if (! $group) {
            return redirect()->route('trips.show', $trip)->with('info', 'Keranjangmu untuk trip ini masih kosong.');
        }

        $methods = $trip->shipping_methods ?? [];

        return view('checkout.show', [
            'trip' => $trip->load(['pickupPoints' => fn ($q) => $q->where('is_active', true)->with('city'), 'seller.sellerProfile']),
            'group' => $group,
            'addresses' => $buyer->addresses()->with('city')->orderByDesc('is_default')->get(),
            'canPickup' => in_array(ShippingMethod::Pickup->value, $methods, true),
            'canDeliver' => (bool) array_intersect([ShippingMethod::Courier->value, ShippingMethod::Cod->value], $methods),
        ]);
    }

    public function store(CheckoutRequest $request, Trip $trip, CheckoutService $checkout): RedirectResponse
    {
        abort_if($request->user()->id === $trip->seller_id, 403);

        $method = FulfillmentMethod::from($request->validated('fulfillment_method'));
        $order = $checkout->checkout(
            $request->user(),
            $trip,
            $method,
            $request->validated('pickup_point_id') ? PickupPoint::find($request->validated('pickup_point_id')) : null,
            $request->validated('address_id') ? Address::find($request->validated('address_id')) : null,
            $request->validated('note'),
        );

        return redirect()->route('orders.show', $order)
            ->with('success', "Pesanan {$order->code} dibuat. Selesaikan pembayaran sebelum batas waktu.");
    }
}
