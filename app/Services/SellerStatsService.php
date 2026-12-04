<?php

namespace App\Services;

use App\Enums\ConversationType;
use App\Enums\OrderStatus;
use App\Enums\TripStatus;
use App\Models\Conversation;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SellerProfile;
use App\Models\Trip;
use App\Support\WeeklyBuckets;
use Illuminate\Support\Collection;

/**
 * Statistik penjual (desain §6) dan badge "Jastiper Terpercaya" (PRD §5.10).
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

    public function dashboard(int $sellerId, int $weeks = 8): array
    {
        $orders = Order::query()->where('seller_id', $sellerId)->whereIn('status', self::COUNTED)
            ->where('created_at', '>=', WeeklyBuckets::start($weeks)->utc())
            ->get(['created_at', 'grand_total', 'fee_total', 'status']);
        $earning = $orders->reject(fn ($o) => $o->status === OrderStatus::Refunded);

        return [
            'ordersWeekly' => WeeklyBuckets::sum($orders->map(fn ($o) => [$o->created_at, 1]), $weeks),
            'feeWeekly' => WeeklyBuckets::sum($earning->map(fn ($o) => [$o->created_at, $o->fee_total]), $weeks),
            'totals' => [
                'orders' => $orders->count(),
                'gross' => (int) $earning->sum('grand_total'),
                'fee' => (int) $earning->sum('fee_total'),
            ],
            'topProducts' => $this->topProducts($sellerId),
            'completionRate' => $this->completionRate($sellerId),
            'responseMinutes' => $this->medianResponseMinutes($sellerId),
        ];
    }

    /** @return Collection<int, object{name: string, qty: int, orders: int}> */
    public function topProducts(int $sellerId, int $limit = 5): Collection
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.seller_id', $sellerId)
            ->whereIn('orders.status', array_map(fn ($s) => $s->value, self::COUNTED))
            ->where('order_items.status', 'active')
            ->groupBy('order_items.product_name_snapshot')
            ->selectRaw('order_items.product_name_snapshot as name, SUM(order_items.qty) as qty, COUNT(DISTINCT orders.id) as orders')
            ->orderByDesc('qty')->limit($limit)->get();
    }

    /** Selesai dibanding semua pesanan yang sudah berakhir (selesai, direfund, sengketa). Null bila belum ada. */
    public function completionRate(int $sellerId): ?float
    {
        $ended = Order::query()->where('seller_id', $sellerId)
            ->whereIn('status', [OrderStatus::Completed, OrderStatus::Refunded, OrderStatus::Disputed])
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $all = (int) $ended->sum();

        return $all ? round(((int) ($ended[OrderStatus::Completed->value] ?? 0)) / $all, 3) : null;
    }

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
