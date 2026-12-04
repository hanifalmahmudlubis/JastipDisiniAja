<?php

namespace App\Services;

use App\Enums\ItemStatus;
use App\Enums\OrderStatus as S;
use App\Events\OrderStatusChanged;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * SATU-SATUNYA tempat yang mengubah `orders.status` (CLAUDE.md, PRD §4, desain §5.3).
 * Memvalidasi transisi + aktor, menulis riwayat, dan menjalankan efek samping.
 */
class OrderStatusService
{
    /**
     * from => [to => aktor yang boleh]. Aktor: buyer, seller, admin, system (scheduler, actor null).
     * Admin boleh semua transisi yang terdaftar (override saat dispute).
     */
    private const TRANSITIONS = [
        'pending_payment' => [
            'waiting_verification' => ['buyer', 'system'],
            'cancelled' => ['buyer', 'seller', 'system'],
        ],
        'waiting_verification' => [
            'paid' => ['seller', 'system'],
            'pending_payment' => ['seller'],
            'refund_requested' => ['seller', 'system'],
            'disputed' => ['buyer'],
        ],
        'paid' => [
            'purchased' => ['seller'],
            'refund_requested' => ['seller', 'system'],
            'disputed' => ['buyer'],
        ],
        'purchased' => [
            'price_adjustment' => ['seller', 'system'],
            'shipped' => ['seller', 'system'],
            'ready_for_pickup' => ['seller'],
            'disputed' => ['buyer'],
        ],
        'price_adjustment' => [
            'purchased' => ['seller', 'system'],
            'refund_requested' => ['buyer', 'system'],
        ],
        'ready_for_pickup' => [
            'delivered' => ['seller'],
            'disputed' => ['buyer', 'seller'],
        ],
        'shipped' => [
            'delivered' => ['buyer', 'system'],
            'disputed' => ['buyer'],
        ],
        'delivered' => [
            'completed' => ['buyer', 'system'],
            'disputed' => ['buyer'],
        ],
        'disputed' => [
            'completed' => [],            // hanya admin
            'refund_requested' => [],     // hanya admin — platform tidak memegang uang (desain §5.3)
        ],
        'refund_requested' => [
            'refunded' => ['buyer', 'system'],
            'disputed' => ['buyer'],
        ],
    ];

    public function transition(Order $order, S $to, ?User $actor, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $to, $actor, $note) {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $this->canTransition($locked, $to, $actor)) {
                throw InvalidOrderTransition::make($from, $to);
            }

            $now = now();
            $locked->forceFill(['status' => $to, 'status_changed_at' => $now]);
            match ($to) {
                S::Cancelled => $locked->cancelled_at = $now,
                S::Delivered => $locked->delivered_at = $now,
                S::Completed => $locked->completed_at = $now,
                default => null,
            };
            $locked->save();

            if (in_array($to, [S::Cancelled, S::Refunded], true)) {
                $this->releaseQuota($locked);
            }

            OrderStatusHistory::create([
                'order_id' => $locked->id,
                'from_status' => $from,
                'to_status' => $to,
                'actor_id' => $actor?->id,
                'note' => $note,
            ]);

            // Sinkronkan instance pemanggil.
            $order->setRawAttributes($locked->getAttributes(), true);

            OrderStatusChanged::dispatch($locked, $from, $to, $actor?->id, $note);

            return $order;
        });
    }

    public function canTransition(Order $order, S $to, ?User $actor): bool
    {
        $allowedActors = self::TRANSITIONS[$order->status->value][$to->value] ?? null;
        if ($allowedActors === null) {
            return false;
        }

        $role = $this->roleOf($order, $actor);

        return $role === 'admin' || ($role !== null && in_array($role, $allowedActors, true));
    }

    /** @return list<S> */
    public function allowedTransitions(Order $order, ?User $actor): array
    {
        $targets = array_keys(self::TRANSITIONS[$order->status->value] ?? []);

        return array_values(array_filter(
            array_map(fn (string $t) => S::from($t), $targets),
            fn (S $to) => $this->canTransition($order, $to, $actor),
        ));
    }

    private function roleOf(Order $order, ?User $actor): ?string
    {
        return match (true) {
            $actor === null => 'system',
            $actor->isAdmin() => 'admin',
            $actor->id === $order->seller_id => 'seller',
            $actor->id === $order->buyer_id => 'buyer',
            default => null,
        };
    }

    /** Kuota produk dikembalikan saat order batal/refund (desain §5.2). */
    private function releaseQuota(Order $order): void
    {
        $items = $order->items()->where('status', ItemStatus::Active)->get(['product_id', 'qty']);

        foreach ($items as $item) {
            $qty = (int) $item->qty;
            // CASE (bukan GREATEST) agar kolom unsigned tidak pernah dihitung negatif di MariaDB.
            Product::withTrashed()->whereKey($item->product_id)->update([
                'sold_count' => DB::raw("CASE WHEN sold_count > {$qty} THEN sold_count - {$qty} ELSE 0 END"),
            ]);
        }
    }
}
