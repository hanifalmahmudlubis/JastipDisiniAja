<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;

/**
 * Review hanya oleh pembeli order delivered/completed, ≤ 30 hari, sekali per order (PRD §5.10).
 */
class ReviewPolicy
{
    public function create(User $user, Order $order): bool
    {
        return $user->id === $order->buyer_id
            && in_array($order->status, [OrderStatus::Delivered, OrderStatus::Completed], true)
            && $order->delivered_at !== null
            && $order->delivered_at->greaterThan(now()->subDays(Setting::int('review_window_days', 30)))
            && ! $order->review()->exists();
    }

    public function update(User $user, Review $review): bool
    {
        return $user->id === $review->buyer_id
            && $review->edit_count < 1
            && $review->created_at->greaterThan(now()->subDays(Setting::int('review_edit_days', 7)));
    }

    public function reply(User $user, Review $review): bool
    {
        return $user->id === $review->seller_id && $review->seller_reply === null;
    }

    public function moderate(User $user, Review $review): bool
    {
        return $user->isAdmin();
    }
}
