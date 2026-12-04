<?php

namespace App\Http\Controllers;

use App\Enums\TripStatus;
use App\Models\Review;
use App\Models\Trip;
use App\Models\User;
use App\Services\ReviewService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SellerProfileController extends Controller
{
    public function show(Request $request, User $user, ReviewService $reviews): View
    {
        $user->load('sellerProfile.city');
        abort_unless($user->isSeller(), 404);

        $filter = $request->query('rating');
        $reviewQuery = Review::query()->where('seller_id', $user->id)->where('is_hidden', false)->with(['buyer:id,name', 'photos'])
            ->when(in_array($filter, ['1', '2', '3', '4', '5'], true), fn ($q) => $q->where('rating', (int) $filter))
            ->when($filter === 'foto', fn ($q) => $q->whereHas('photos'))
            ->when($request->query('sort') === 'helpful', fn ($q) => $q->orderByDesc('helpful_count'), fn ($q) => $q->latest());

        return view('sellers.show', [
            'reviews' => $reviewQuery->paginate(10, ['*'], 'ulasan')->withQueryString(),
            'summary' => $reviews->summary($user->id),
            'filter' => $filter,
            'seller' => $user,
            'trips' => Trip::query()->where('seller_id', $user->id)->publiclyVisible()
                ->withCardData()->latest('depart_date')->paginate(9),
            'finishedTrips' => Trip::query()->where('seller_id', $user->id)
                ->where('status', TripStatus::Finished)->count(),
        ]);
    }
}
