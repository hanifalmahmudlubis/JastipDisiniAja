<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\DomainRuleException;
use App\Models\BuyerRating;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Rating penjual ke pembeli (PRD §5.10 opsional): tepat bayar & mudah dihubungi, sekali per order.
 * Hanya terlihat oleh penjual (bukan pembeli itu sendiri, bukan publik).
 */
class BuyerRatingService
{
    public const RATEABLE = [OrderStatus::Completed, OrderStatus::Refunded];

    public function canRate(Order $order): bool
    {
        return in_array($order->status, self::RATEABLE, true) && ! BuyerRating::query()->where('order_id', $order->id)->exists();
    }

    public function rate(Order $order, User $seller, array $data): BuyerRating
    {
        if (! in_array($order->status, self::RATEABLE, true)) {
            throw new DomainRuleException('Pembeli bisa dinilai setelah pesanan selesai.');
        }

        $rating = new BuyerRating($data);
        $rating->forceFill(['order_id' => $order->id, 'seller_id' => $seller->id, 'buyer_id' => $order->buyer_id]);

        try {
            $rating->save();
        } catch (UniqueConstraintViolationException) {
            throw new DomainRuleException('Pembeli ini sudah kamu nilai untuk pesanan ini.');
        }

        return $rating;
    }

    /** Ringkasan rating pembeli dari semua penjual: rata-rata per aspek + jumlah. */
    public function summary(int $buyerId): array
    {
        $row = BuyerRating::query()->where('buyer_id', $buyerId)
            ->selectRaw('COUNT(*) as total, AVG(rating_payment) as payment, AVG(rating_communication) as communication')->first();

        return [
            'count' => (int) $row->total,
            'payment' => $row->total ? round((float) $row->payment, 1) : null,
            'communication' => $row->total ? round((float) $row->communication, 1) : null,
        ];
    }
}
