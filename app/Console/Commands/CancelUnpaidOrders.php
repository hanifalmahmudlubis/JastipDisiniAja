<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Exceptions\DomainRuleException;
use App\Models\Order;
use App\Services\OrderStatusService;
use Illuminate\Console\Command;

/**
 * Order `pending_payment` yang lewat `payment_due_at` dibatalkan sistem & kuota dilepas (desain §5.6).
 */
class CancelUnpaidOrders extends Command
{
    protected $signature = 'jastip:cancel-unpaid';

    protected $description = 'Batalkan pesanan yang belum dibayar melewati batas waktu';

    public function handle(OrderStatusService $status): int
    {
        $count = 0;

        Order::query()
            ->where('status', OrderStatus::PendingPayment)
            ->where('payment_due_at', '<', now())
            ->orderBy('id')
            ->chunkById(100, function ($orders) use ($status, &$count) {
                foreach ($orders as $order) {
                    try {
                        $status->transition($order, OrderStatus::Cancelled, null, 'Batas waktu pembayaran lewat');
                        $count++;
                    } catch (DomainRuleException) {
                        // status sudah berubah oleh proses lain — lewati
                    }
                }
            });

        $this->info("{$count} pesanan dibatalkan.");

        return self::SUCCESS;
    }
}
