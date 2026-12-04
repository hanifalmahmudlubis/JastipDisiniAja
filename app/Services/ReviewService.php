<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Review;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Review bintang (PRD §5.10). Satu review per order; rata-rata penjual disimpan di seller_profiles.
 */
class ReviewService
{
    public const TAGS = ['Barang original', 'Fast response', 'Packing rapi', 'Sesuai estimasi harga'];

    public function __construct(private OrderStatusService $status, private ImageService $images) {}

    /** @param list<UploadedFile> $photos */
    public function create(Order $order, User $buyer, array $data, array $photos = []): Review
    {
        return DB::transaction(function () use ($order, $buyer, $data, $photos) {
            $review = new Review($data);
            $review->forceFill([
                'order_id' => $order->id,
                'buyer_id' => $buyer->id,
                'seller_id' => $order->seller_id,
            ])->save();

            foreach ($photos as $photo) {
                $review->photos()->create(['path' => $this->images->storePublic($photo, 'reviews', 1200)]);
            }

            // Memberi review langsung menyelesaikan pesanan (PRD §5.10).
            if ($order->status === OrderStatus::Delivered) {
                $this->status->transition($order, OrderStatus::Completed, $buyer, 'Pembeli memberi ulasan');
            }

            $this->recalculate($order->seller_id);

            return $review;
        });
    }

    public function update(Review $review, array $data): Review
    {
        DB::transaction(function () use ($review, $data) {
            $review->fill($data);
            $review->forceFill(['edit_count' => $review->edit_count + 1, 'edited_at' => now()])->save();
            $this->recalculate($review->seller_id);
        });

        return $review;
    }

    public function reply(Review $review, string $reply): void
    {
        $review->forceFill(['seller_reply' => $reply, 'seller_replied_at' => now()])->save();
    }

    public function toggleHelpful(Review $review, User $user): bool
    {
        $exists = DB::table('review_helpfuls')->where('review_id', $review->id)->where('user_id', $user->id)->exists();

        if ($exists) {
            DB::table('review_helpfuls')->where('review_id', $review->id)->where('user_id', $user->id)->delete();
            $review->decrement('helpful_count');
        } else {
            DB::table('review_helpfuls')->insert(['review_id' => $review->id, 'user_id' => $user->id, 'created_at' => now()]);
            $review->increment('helpful_count');
        }

        return ! $exists;
    }

    /** Moderasi admin: sembunyikan tanpa menghapus; tidak dihitung di rata-rata. */
    public function setHidden(Review $review, bool $hidden): void
    {
        $review->forceFill(['is_hidden' => $hidden])->save();
        $this->recalculate($review->seller_id);
    }

    public function recalculate(int $sellerId): void
    {
        $stats = Review::query()->where('seller_id', $sellerId)->where('is_hidden', false)
            ->selectRaw('COUNT(*) as total, AVG(rating) as average')->first();

        SellerProfile::query()->where('user_id', $sellerId)->update([
            'rating_count' => (int) $stats->total,
            'rating_avg' => $stats->total ? round((float) $stats->average, 1) : 0,
        ]);
    }

    /** Ringkasan untuk profil penjual: distribusi 5→1 dan rata-rata per aspek. */
    public function summary(int $sellerId): array
    {
        $base = Review::query()->where('seller_id', $sellerId)->where('is_hidden', false);

        $distribution = (clone $base)->selectRaw('rating, COUNT(*) as total')->groupBy('rating')->pluck('total', 'rating');
        $aspects = (clone $base)->selectRaw('AVG(rating_accuracy) as accuracy, AVG(rating_communication) as communication, AVG(rating_timeliness) as timeliness, AVG(rating_packaging) as packaging')->first();

        return [
            'distribution' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($s) => [$s => (int) ($distribution[$s] ?? 0)])->all(),
            'aspects' => [
                'Kesesuaian barang' => $aspects?->accuracy,
                'Komunikasi' => $aspects?->communication,
                'Ketepatan waktu' => $aspects?->timeliness,
                'Pengemasan' => $aspects?->packaging,
            ],
        ];
    }
}
