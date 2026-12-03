<?php

namespace App\Http\Controllers;

use App\Enums\TripStatus;
use App\Models\Trip;
use App\Models\User;
use Illuminate\View\View;

class SellerProfileController extends Controller
{
    public function show(User $user): View
    {
        $user->load('sellerProfile.city');
        abort_unless($user->isSeller(), 404);

        return view('sellers.show', [
            'seller' => $user,
            'trips' => Trip::query()->where('seller_id', $user->id)->publiclyVisible()
                ->withCardData()->latest('depart_date')->paginate(9),
            'finishedTrips' => Trip::query()->where('seller_id', $user->id)
                ->where('status', TripStatus::Finished)->count(),
        ]);
    }
}
