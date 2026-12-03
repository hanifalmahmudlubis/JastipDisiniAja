<?php

namespace App\Http\Controllers;

use App\Services\TripCatalog;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(TripCatalog $catalog): View
    {
        return view('home', [
            'closingSoon' => $catalog->closingSoon(),
            'latest' => $catalog->latest(),
            'popularCities' => $catalog->popularDestinations(),
        ]);
    }
}
