<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\VerificationStatus;
use App\Models\Order;
use App\Models\SellerProfile;
use App\Services\TripCatalog;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(TripCatalog $catalog): View
    {
        $sellers = SellerProfile::query()->where('verification_status', VerificationStatus::Approved);

        return view('home', [
            'closingSoon' => $catalog->closingSoon(),
            'latest' => $catalog->latest(),
            'popularCities' => $catalog->popularDestinations(),
            // Angka kepercayaan nyata untuk widget hero (bukan angka karangan).
            'trust' => [
                'sellers' => (clone $sellers)->count(),
                'completed' => Order::query()->where('status', OrderStatus::Completed)->count(),
                'rating' => round((float) (clone $sellers)->where('rating_count', '>', 0)->avg('rating_avg'), 1),
                'faces' => (clone $sellers)->latest('verified_at')->limit(4)->pluck('shop_name'),
            ],
        ]);
    }
}
