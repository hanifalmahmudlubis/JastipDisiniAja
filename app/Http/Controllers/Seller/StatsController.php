<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Services\SellerStatsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatsController extends Controller
{
    public function __invoke(Request $request, SellerStatsService $stats): View
    {
        $user = $request->user();

        return view('seller.stats', [
            'profile' => $user->sellerProfile,
            ...$stats->dashboard($user->id),
        ]);
    }
}
