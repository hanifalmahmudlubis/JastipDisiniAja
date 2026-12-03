<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum OrderStatus: string
{
    use HasLabel;

    case PendingPayment = 'pending_payment';
    case WaitingVerification = 'waiting_verification';
    case Paid = 'paid';
    case Purchased = 'purchased';
    case PriceAdjustment = 'price_adjustment';
    case ReadyForPickup = 'ready_for_pickup';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Completed = 'completed';
    case Disputed = 'disputed';
    case RefundRequested = 'refund_requested';
    case Refunded = 'refunded';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Menunggu Pembayaran',
            self::WaitingVerification => 'Menunggu Verifikasi',
            self::Paid => 'Dibayar',
            self::Purchased => 'Barang Dibeli',
            self::PriceAdjustment => 'Penyesuaian Harga',
            self::ReadyForPickup => 'Siap Diambil',
            self::Shipped => 'Dikirim',
            self::Delivered => 'Diterima',
            self::Completed => 'Selesai',
            self::Disputed => 'Dalam Sengketa',
            self::RefundRequested => 'Proses Refund',
            self::Refunded => 'Dikembalikan',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PendingPayment, self::WaitingVerification, self::PriceAdjustment, self::RefundRequested => 'warning',
            self::Paid, self::Delivered, self::Completed => 'success',
            self::Purchased, self::ReadyForPickup, self::Shipped => 'info',
            self::Disputed => 'danger',
            self::Refunded, self::Cancelled => 'neutral',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Completed, self::Refunded, self::Cancelled], true);
    }

    /** Siapa yang harus bertindak berikutnya (DESIGN.md §4). */
    public function nextActor(): ?string
    {
        return match ($this) {
            self::PendingPayment, self::PriceAdjustment, self::ReadyForPickup, self::Shipped, self::Delivered => 'buyer',
            self::WaitingVerification, self::Paid, self::Purchased, self::RefundRequested => 'seller',
            self::Disputed => 'admin',
            self::Completed, self::Refunded, self::Cancelled => null,
        };
    }

    /** Status yang menahan kuota (order masih aktif). */
    public function holdsQuota(): bool
    {
        return ! in_array($this, [self::Cancelled, self::Refunded], true);
    }
}
