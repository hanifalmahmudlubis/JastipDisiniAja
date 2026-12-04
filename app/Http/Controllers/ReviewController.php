<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewRequest;
use App\Models\Order;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Tulis/ubah ulasan pembeli & tandai "Membantu" (PRD §5.10). Order orang lain → 404.
 */
class ReviewController extends Controller
{
    public function create(Request $request, Order $order): View
    {
        $this->ensureBuyer($request, $order);
        Gate::authorize('create', [Review::class, $order]);

        return view('reviews.form', ['order' => $order->load('items', 'seller.sellerProfile'), 'review' => new Review, 'tags' => ReviewService::TAGS]);
    }

    public function store(ReviewRequest $request, Order $order, ReviewService $reviews): RedirectResponse
    {
        $this->ensureBuyer($request, $order);
        Gate::authorize('create', [Review::class, $order]);

        $reviews->create($order, $request->user(), $request->reviewData(), $request->file('photos', []));

        return redirect()->route('orders.show', $order)->with('success', 'Terima kasih atas ulasannya! Pesanan selesai.');
    }

    public function edit(Request $request, Order $order): View
    {
        $this->ensureBuyer($request, $order);
        $review = $order->review()->firstOrFail();
        Gate::authorize('update', $review);

        return view('reviews.form', ['order' => $order->load('items', 'seller.sellerProfile'), 'review' => $review, 'tags' => ReviewService::TAGS]);
    }

    public function update(ReviewRequest $request, Order $order, ReviewService $reviews): RedirectResponse
    {
        $this->ensureBuyer($request, $order);
        $review = $order->review()->firstOrFail();
        Gate::authorize('update', $review);

        $reviews->update($review, $request->reviewData());

        return redirect()->route('orders.show', $order)->with('success', 'Ulasan diperbarui.');
    }

    public function helpful(Request $request, Review $review, ReviewService $reviews): RedirectResponse
    {
        abort_if($review->is_hidden || $review->buyer_id === $request->user()->id, 404);
        $reviews->toggleHelpful($review, $request->user());

        return back();
    }

    private function ensureBuyer(Request $request, Order $order): void
    {
        abort_unless($order->buyer_id === $request->user()->id, 404);
    }
}
