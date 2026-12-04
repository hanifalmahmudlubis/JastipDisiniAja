<?php

namespace App\Listeners;

use App\Events\OrderStatusChanged;
use App\Notifications\OrderStatusChangedNotification;

/**
 * Beri tahu pihak order yang BUKAN pelaku perubahan (PRD §5.9). Perubahan oleh sistem → keduanya.
 */
class SendOrderStatusNotifications
{
    public function handle(OrderStatusChanged $event): void
    {
        $order = $event->order->loadMissing(['buyer', 'seller']);

        foreach ([$order->buyer, $order->seller] as $party) {
            if ($party && $party->id !== $event->actorId) {
                $party->notify(new OrderStatusChangedNotification($order, $event->to, $event->note));
            }
        }
    }
}
