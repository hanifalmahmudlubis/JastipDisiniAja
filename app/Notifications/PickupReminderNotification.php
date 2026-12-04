<?php

namespace App\Notifications;

use App\Models\Order;

class PickupReminderNotification extends AppNotification
{
    public function __construct(public Order $order, public int $days) {}

    protected function payload(object $notifiable): array
    {
        return [
            'title' => 'Jangan lupa ambil pesananmu',
            'body' => "{$this->order->code} sudah siap diambil sejak {$this->days} hari lalu.",
            'url' => route('orders.show', $this->order),
            'icon' => 'building-storefront',
        ];
    }
}
