<?php

namespace App\Services;

use App\Enums\ProductStatus;
use App\Exceptions\DomainRuleException;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;

/**
 * Moderasi konten oleh admin (PRD §5.12): produk tertahan, sembunyikan produk/ulasan. Semua diaudit.
 */
class ModerationService
{
    public function __construct(private AuditLogger $audit, private ReviewService $reviews) {}

    public function approveProduct(Product $product, User $admin): void
    {
        if ($product->status !== ProductStatus::Held) {
            throw new DomainRuleException('Produk ini tidak sedang ditahan.');
        }

        $product->forceFill(['status' => ProductStatus::Active, 'held_reason' => null])->save();
        $this->audit->log('product.approved', $product, ['status' => 'held'], ['status' => 'active'], $admin);
    }

    public function hideProduct(Product $product, User $admin, string $reason): void
    {
        if ($product->status === ProductStatus::Hidden) {
            return;
        }

        $old = $product->status;
        $product->forceFill(['status' => ProductStatus::Hidden, 'held_reason' => $reason])->save();
        $this->audit->log('product.hidden', $product, ['status' => $old], ['status' => 'hidden', 'reason' => $reason], $admin);
    }

    public function unhideProduct(Product $product, User $admin): void
    {
        if ($product->status !== ProductStatus::Hidden) {
            return;
        }

        $product->forceFill(['status' => ProductStatus::Active, 'held_reason' => null])->save();
        $this->audit->log('product.unhidden', $product, ['status' => 'hidden'], ['status' => 'active'], $admin);
    }

    public function setReviewHidden(Review $review, User $admin, bool $hidden, ?string $reason = null): void
    {
        if ($review->is_hidden === $hidden) {
            return;
        }

        $this->reviews->setHidden($review, $hidden);
        $this->audit->log($hidden ? 'review.hidden' : 'review.unhidden', $review,
            ['is_hidden' => ! $hidden], array_filter(['is_hidden' => $hidden, 'reason' => $reason], fn ($v) => $v !== null), $admin);
    }
}
