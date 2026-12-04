<?php

namespace App\Services;

use App\Enums\ConversationType;
use App\Enums\OrderStatus;
use App\Enums\TripStatus;
use App\Models\Conversation;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\SellerProfile;
use App\Models\Trip;

/**
 * Angka profil penjual (order selesai, sengketa, waktu respons) dan badge "Jastiper Terpercaya" (PRD §5.10).
 */
class SellerStatsService
{
    public const TRUSTED_MIN_RATING = 4.7;

    public const TRUSTED_MIN_COMPLETED = 20;

    public const TRUSTED_MAX_DISPUTE_RATE = 0.03;

    /** Pesanan yang benar-benar berjalan (bukan batal / belum bayar). */
    private const COUNTED = [
        OrderStatus::Paid, OrderStatus::Purchased, OrderStatus::PriceAdjustment, OrderStatus::ReadyForPickup,
        OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Completed, OrderStatus::Disputed,
        OrderStatus::RefundRequested, OrderStatus::Refunded,
    ];

    /**
     * Median menit dari pesan pertama pembeli sampai balasan pertama penjual per percakapan
     * buyer_seller dalam 30 hari terakhir (desain §5.11). Null bila belum ada data.
     */
    public function medianResponseMinutes(int $sellerId, int $days = 30): ?int
    {
        $conversations = Conversation::query()
            ->where('type', ConversationType::BuyerSeller)
            ->whereHas('participants', fn ($q) => $q->where('user_id', $sellerId))
            ->where('last_message_at', '>=', now()->subDays($days))
            ->with(['messages' => fn ($q) => $q->where('created_at', '>=', now()->subDays($days))->orderBy('id')->select('id', 'conversation_id', 'sender_id', 'created_at')])
            ->limit(500)->get();

        $minutes = [];
        foreach ($conversations as $conversation) {
            $firstBuyer = $conversation->messages->first(fn ($m) => $m->sender_id !== $sellerId);
            if (! $firstBuyer) {
                continue;
            }
            $reply = $conversation->messages->first(fn ($m) => $m->sender_id === $sellerId && $m->id > $firstBuyer->id);
            if ($reply) {
                $minutes[] = max(0, (int) round($firstBuyer->created_at->diffInMinutes($reply->created_at)));
            }
        }

        if (! $minutes) {
            return null;
        }

        sort($minutes);
        $mid = intdiv(count($minutes), 2);

        return count($minutes) % 2 ? $minutes[$mid] : (int) round(($minutes[$mid - 1] + $minutes[$mid]) / 2);
    }

    /** Hitung ulang angka di seller_profiles + badge terpercaya. */
    public function recalculate(SellerProfile $profile): SellerProfile
    {
        $sellerId = $profile->user_id;
        $completed = Order::query()->where('seller_id', $sellerId)->where('status', OrderStatus::Completed)->count();
        $paidOrders = Order::query()->where('seller_id', $sellerId)->whereIn('status', self::COUNTED)->count();
        $disputes = Dispute::query()->whereHas('order', fn ($q) => $q->where('seller_id', $sellerId))->count();
        $disputeRate = $paidOrders ? round($disputes / $paidOrders, 4) : 0.0;

        $profile->forceFill([
            'completed_orders_count' => $completed,
            'completed_trips_count' => Trip::query()->where('seller_id', $sellerId)->where('status', TripStatus::Finished)->count(),
            'dispute_rate' => $disputeRate,
            'avg_response_minutes' => $this->medianResponseMinutes($sellerId),
            'is_trusted' => (float) $profile->rating_avg >= self::TRUSTED_MIN_RATING
                && $completed >= self::TRUSTED_MIN_COMPLETED
                && $disputeRate < self::TRUSTED_MAX_DISPUTE_RATE,
        ])->save();

        return $profile;
    }
}
