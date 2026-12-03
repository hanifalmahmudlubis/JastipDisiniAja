<?php

namespace App\Http\Controllers\Seller;

use App\Enums\ShippingMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\TripRequest;
use App\Models\City;
use App\Models\Trip;
use App\Services\TripService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TripController extends Controller
{
    public function __construct(private TripService $trips) {}

    public function index(Request $request): View
    {
        return view('seller.trips.index', [
            'trips' => $request->user()->trips()
                ->with(['originCity:id,name', 'destinationCity:id,name'])
                ->withCount(['products', 'orders'])
                ->latest()
                ->paginate(15),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Trip::class);

        return view('seller.trips.create', $this->formData($request, new Trip(['shipping_methods' => ['courier']])));
    }

    public function store(TripRequest $request): RedirectResponse
    {
        Gate::authorize('create', Trip::class);

        $trip = $this->trips->create(
            $request->user(),
            $request->tripData(),
            (array) $request->validated('pickup_point_ids', []),
            $request->file('cover'),
        );

        return redirect()->route('seller.trips.show', $trip)
            ->with('success', 'Trip tersimpan sebagai draf. Tambahkan produk lalu publikasikan.');
    }

    public function show(Trip $trip): View
    {
        Gate::authorize('update', $trip);

        return view('seller.trips.show', [
            'trip' => $trip->load(['originCity', 'destinationCity', 'pickupPoints', 'products' => fn ($q) => $q->with(['category', 'images'])->latest()]),
            'hasOrders' => $this->trips->hasOrders($trip),
        ]);
    }

    public function edit(Request $request, Trip $trip): View
    {
        Gate::authorize('update', $trip);

        return view('seller.trips.edit', $this->formData($request, $trip->load('pickupPoints')) + [
            'locked' => $this->trips->hasOrders($trip),
        ]);
    }

    public function update(TripRequest $request, Trip $trip): RedirectResponse
    {
        Gate::authorize('update', $trip);

        $ignored = $this->trips->update(
            $trip,
            $request->tripData(),
            (array) $request->validated('pickup_point_ids', []),
            $request->file('cover'),
        );

        $redirect = redirect()->route('seller.trips.show', $trip)->with('success', 'Perubahan trip disimpan.');

        return $ignored
            ? $redirect->with('info', 'Kota, tanggal, kuota, dan metode tidak diubah karena trip sudah punya pesanan.')
            : $redirect;
    }

    public function destroy(Trip $trip): RedirectResponse
    {
        Gate::authorize('delete', $trip);
        $this->trips->delete($trip);

        return redirect()->route('seller.trips.index')->with('success', 'Trip dihapus.');
    }

    public function publish(Trip $trip): RedirectResponse
    {
        Gate::authorize('changeStatus', $trip);
        $this->trips->publish($trip);

        return back()->with('success', 'Trip dipublikasikan dan sudah bisa dipesan.');
    }

    public function close(Trip $trip): RedirectResponse
    {
        Gate::authorize('changeStatus', $trip);
        $this->trips->close($trip);

        return back()->with('success', 'Order untuk trip ini ditutup.');
    }

    public function reopen(Request $request, Trip $trip): RedirectResponse
    {
        Gate::authorize('changeStatus', $trip);
        $data = $request->validate(['close_order_at' => ['required', 'date']]);
        $this->trips->reopen($trip, Carbon::parse($data['close_order_at'], config('app.display_timezone'))->utc());

        return back()->with('success', 'Trip dibuka lagi.');
    }

    public function status(Request $request, Trip $trip): RedirectResponse
    {
        Gate::authorize('changeStatus', $trip);
        $data = $request->validate(['status' => ['required', 'in:shopping,delivering']], [
            'status.in' => 'Status hanya bisa diubah ke "Sedang Belanja" atau "Sedang Dikirim".',
        ]);

        $data['status'] === 'shopping' ? $this->trips->markShopping($trip) : $this->trips->markDelivering($trip);

        return back()->with('success', 'Status trip diperbarui.');
    }

    public function cancel(Request $request, Trip $trip): RedirectResponse
    {
        Gate::authorize('changeStatus', $trip);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']]);
        $this->trips->cancel($trip, $data['reason']);

        return back()->with('success', 'Trip dibatalkan.');
    }

    private function formData(Request $request, Trip $trip): array
    {
        return [
            'trip' => $trip,
            'cities' => City::query()->orderBy('name')->pluck('name', 'id'),
            'methods' => ShippingMethod::options(),
            'pickupPoints' => $request->user()->pickupPoints()->where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
