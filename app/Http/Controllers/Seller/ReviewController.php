<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request, ReviewService $reviews): View
    {
        $userId = $request->user()->id;

        return view('seller.reviews.index', [
            'reviews' => Review::query()->where('seller_id', $userId)->with(['buyer:id,name', 'order:id,code', 'photos'])->latest()->paginate(15),
            'summary' => $reviews->summary($userId),
            'profile' => $request->user()->sellerProfile,
        ]);
    }

    public function reply(Request $request, Review $review, ReviewService $reviews): RedirectResponse
    {
        Gate::authorize('reply', $review);
        $data = $request->validate(['reply' => ['required', 'string', 'min:2', 'max:1000']], [], ['reply' => 'balasan']);
        $reviews->reply($review, $data['reply']);

        return back()->with('success', 'Balasan terkirim.');
    }
}
