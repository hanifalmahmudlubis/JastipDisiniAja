<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Services\TripService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TripModerationController extends Controller
{
    public function hide(Request $request, Trip $trip, TripService $trips): RedirectResponse
    {
        Gate::authorize('moderate', $trip);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']]);
        $trips->hide($trip, $request->user(), $data['reason']);

        return back()->with('success', 'Trip disembunyikan dari publik.');
    }

    public function unhide(Request $request, Trip $trip, TripService $trips): RedirectResponse
    {
        Gate::authorize('moderate', $trip);
        $trips->unhide($trip, $request->user());

        return back()->with('success', 'Trip ditampilkan lagi.');
    }
}
