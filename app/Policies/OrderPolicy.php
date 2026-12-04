<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;

/**
 * Mencegah IDOR pada order (PRD §9, §12). Pihak order = pembeli & penjual; admin bisa melihat.
 */
class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $user->isAdmin() || $order->isPartOf($user);
    }

    public function uploadProof(User $user, Order $order): bool
    {
        return $user->id === $order->buyer_id && $order->status === OrderStatus::PendingPayment;
    }

    public function cancel(User $user, Order $order): bool
    {
        return $user->id === $order->buyer_id && $order->status === OrderStatus::PendingPayment;
    }

    /** Aksi penjual atas order di tripnya. */
    public function manage(User $user, Order $order): bool
    {
        return $user->isSeller() && $user->id === $order->seller_id;
    }

    public function viewPaymentProof(User $user, Payment $payment): bool
    {
        return $this->view($user, $payment->order);
    }
}
