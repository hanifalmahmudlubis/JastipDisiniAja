<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Order;
use App\Models\PickupPoint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PickupPointController extends Controller
{
    public function index(Request $request): View
    {
        return view('seller.pickup-points.index', [
            'points' => $request->user()->pickupPoints()->with('city:id,name')->orderByDesc('is_active')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('seller.pickup-points.form', ['point' => new PickupPoint(['is_active' => true]), 'cities' => $this->cities()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $point = new PickupPoint($this->validated($request));
        $point->seller_id = $request->user()->id;
        $point->save();

        return redirect()->route('seller.pickup-points.index')->with('success', 'Titik ambil ditambahkan.');
    }

    public function edit(PickupPoint $pickupPoint): View
    {
        Gate::authorize('update', $pickupPoint);

        return view('seller.pickup-points.form', ['point' => $pickupPoint, 'cities' => $this->cities()]);
    }

    public function update(Request $request, PickupPoint $pickupPoint): RedirectResponse
    {
        Gate::authorize('update', $pickupPoint);
        $pickupPoint->update($this->validated($request));

        return redirect()->route('seller.pickup-points.index')->with('success', 'Titik ambil diperbarui.');
    }

    /** Titik yang sudah dipakai trip/order hanya dinonaktifkan agar lokasi order berjalan tidak hilang. */
    public function destroy(PickupPoint $pickupPoint): RedirectResponse
    {
        Gate::authorize('delete', $pickupPoint);

        $used = $pickupPoint->trips()->exists()
            || Order::where('pickup_point_id', $pickupPoint->id)->exists();

        if ($used) {
            $pickupPoint->update(['is_active' => false]);

            return redirect()->route('seller.pickup-points.index')
                ->with('success', 'Titik ambil dinonaktifkan (masih dipakai trip/pesanan lama).');
        }

        $pickupPoint->delete();

        return redirect()->route('seller.pickup-points.index')->with('success', 'Titik ambil dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:500'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'landmark_note' => ['nullable', 'string', 'max:255'],
            'opening_hours' => ['nullable', 'string', 'max:120'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }

    private function cities()
    {
        return City::query()->orderBy('name')->pluck('name', 'id');
    }
}
