<?php

namespace App\Notifications;

use App\Models\Order;

class PickupLockedNotification extends AppNotification
{
    public function __construct(public Order $order) {}

    protected function payload(object $notifiable): array
    {
        return [
            'title' => 'Kode ambil terkunci',
            'body' => "{$this->order->code}: 5 kali salah memasukkan kode. Perlu dicek & direset.",
            'url' => route('admin.orders.show', $this->order),
            'icon' => 'exclamation-triangle',
        ];
    }
}
