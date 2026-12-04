<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\BuyerRatingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BuyerRatingController extends Controller
{
    public function store(Request $request, Order $order, BuyerRatingService $ratings): RedirectResponse
    {
        Gate::authorize('manage', $order);
        $data = $request->validate([
            'rating_payment' => ['required', 'integer', 'between:1,5'],
            'rating_communication' => ['required', 'integer', 'between:1,5'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [], ['rating_payment' => 'nilai ketepatan bayar', 'rating_communication' => 'nilai komunikasi', 'note' => 'catatan']);

        $ratings->rate($order, $request->user(), $data);

        return back()->with('success', 'Terima kasih! Penilaianmu membantu penjual lain.');
    }
}
