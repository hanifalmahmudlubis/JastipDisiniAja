<?php

namespace App\Events;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Dipicu OrderStatusService setiap transisi; baru disebarkan setelah transaksi DB commit
 * (tidak ada notifikasi untuk perubahan yang di-rollback).
 */
class OrderStatusChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public Order $order,
        public ?OrderStatus $from,
        public OrderStatus $to,
        public ?int $actorId,
        public ?string $note = null,
    ) {}
}
