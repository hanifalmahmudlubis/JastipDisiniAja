<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Follow penjual, langganan kota tujuan, bookmark trip (PRD §5.3, §8 Pembeli).
 */
class SocialController extends Controller
{
    public function follow(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->loadMissing('sellerProfile')->isSeller(), 404);
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Kamu tidak bisa mengikuti tokomu sendiri.');
        }

        $request->user()->following()->syncWithoutDetaching([$user->id]);

        return back()->with('success', 'Kamu mengikuti '.($user->sellerProfile->shop_name ?? $user->name).'. Trip barunya akan dikabarkan.');
    }

    public function unfollow(Request $request, User $user): RedirectResponse
    {
        $request->user()->following()->detach($user->id);

        return back()->with('success', 'Berhenti mengikuti.');
    }

    public function subscribeCity(Request $request, City $city): RedirectResponse
    {
        $request->user()->subscribedCities()->syncWithoutDetaching([$city->id]);

        return back()->with('success', "Kamu akan dikabari saat ada trip ke {$city->name}.");
    }

    public function unsubscribeCity(Request $request, City $city): RedirectResponse
    {
        $request->user()->subscribedCities()->detach($city->id);

        return back()->with('success', 'Langganan kota dihapus.');
    }

    public function bookmark(Request $request, Trip $trip): RedirectResponse
    {
        abort_unless(Gate::forUser($request->user())->allows('view', $trip), 404);
        $request->user()->bookmarkedTrips()->syncWithoutDetaching([$trip->id]);

        return back()->with('success', 'Trip disimpan.');
    }

    public function unbookmark(Request $request, Trip $trip): RedirectResponse
    {
        $request->user()->bookmarkedTrips()->detach($trip->id);

        return back()->with('success', 'Trip dihapus dari simpanan.');
    }

    public function following(Request $request): View
    {
        return view('social.following', [
            'sellers' => $request->user()->following()->with('sellerProfile')->get(),
        ]);
    }

    public function cities(Request $request): View
    {
        return view('social.cities', [
            'subscribed' => $request->user()->subscribedCities()->orderBy('name')->get(),
            'cities' => City::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function bookmarks(Request $request): View
    {
        return view('social.bookmarks', [
            'trips' => $request->user()->bookmarkedTrips()->withCardData()->orderBy('close_order_at')->get(),
        ]);
    }
}
