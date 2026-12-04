<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;

class OrderStatusChangedNotification extends AppNotification
{
    public function __construct(public Order $order, public OrderStatus $to, public ?string $note = null) {}

    protected function payload(object $notifiable): array
    {
        $isSeller = $notifiable->id === $this->order->seller_id;

        $title = match ($this->to) {
            OrderStatus::WaitingVerification => 'Bukti transfer masuk',
            OrderStatus::Paid => 'Pembayaran diterima',
            OrderStatus::PendingPayment => 'Bukti transfer ditolak',
            OrderStatus::Purchased => 'Barang sudah dibeli',
            OrderStatus::PriceAdjustment => 'Ada penyesuaian harga',
            OrderStatus::ReadyForPickup => 'Pesanan siap diambil',
            OrderStatus::Shipped => 'Pesanan dikirim',
            OrderStatus::Delivered => 'Pesanan diterima',
            OrderStatus::Completed => 'Pesanan selesai',
            OrderStatus::Disputed => 'Pesanan masuk sengketa',
            OrderStatus::RefundRequested => 'Proses refund dimulai',
            OrderStatus::Refunded => 'Dana sudah dikembalikan',
            OrderStatus::Cancelled => 'Pesanan dibatalkan',
        };

        return [
            'title' => $title,
            'body' => trim("{$this->order->code}: {$this->to->label()}. ".($this->note ?? '')),
            'url' => $isSeller ? route('seller.orders.show', $this->order) : route('orders.show', $this->order),
            'icon' => 'receipt',
            'order_id' => $this->order->id,
        ];
    }
}
