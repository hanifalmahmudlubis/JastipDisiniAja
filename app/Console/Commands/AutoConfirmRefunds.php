<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Exceptions\DomainRuleException;
use App\Models\Order;
use App\Models\Setting;
use App\Services\OrderStatusService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Bukti refund ≥ N hari tanpa respons pembeli → `refunded` (desain §5.5). */
class AutoConfirmRefunds extends Command
{
    protected $signature = 'jastip:auto-confirm-refunds';

    protected $description = 'Konfirmasi otomatis refund yang tidak direspons pembeli';

    public function handle(OrderStatusService $status): int
    {
        $days = Setting::int('refund_auto_confirm_days', 3);
        $count = 0;

        Order::query()->where('status', OrderStatus::RefundRequested)
            ->whereHas('payments', fn ($q) => $q->where('type', PaymentType::Refund)->where('status', PaymentStatus::Waiting)
                ->whereNotNull('proof_path')->where('proof_uploaded_at', '<=', now()->subDays($days)))
            ->chunkById(100, function ($orders) use ($status, $days, &$count) {
                foreach ($orders as $order) {
                    try {
                        DB::transaction(function () use ($order, $status, $days) {
                            $order->payments()->where('type', PaymentType::Refund)->where('status', PaymentStatus::Waiting)->whereNotNull('proof_path')
                                ->update(['status' => PaymentStatus::Accepted->value, 'verified_at' => now()]);
                            $status->transition($order, OrderStatus::Refunded, null, "Refund otomatis dikonfirmasi setelah {$days} hari");
                        });
                        $count++;
                    } catch (DomainRuleException) {
                    }
                }
            });

        $this->info("{$count} refund dikonfirmasi.");

        return self::SUCCESS;
    }
}
