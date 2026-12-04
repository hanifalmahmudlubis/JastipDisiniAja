<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Exceptions\DomainRuleException;
use App\Models\Order;
use App\Models\Setting;
use App\Services\OrderStatusService;
use Illuminate\Console\Command;

/** `shipped` ≥ N hari (default 7) → `delivered` (PRD §4). */
class AutoConfirmDelivered extends Command
{
    protected $signature = 'jastip:auto-confirm-delivered';

    protected $description = 'Tandai diterima otomatis pesanan yang sudah lama dikirim';

    public function handle(OrderStatusService $status): int
    {
        $days = Setting::int('auto_confirm_shipped_days', 7);
        $count = 0;

        Order::query()->where('status', OrderStatus::Shipped)->where('status_changed_at', '<=', now()->subDays($days))
            ->chunkById(100, function ($orders) use ($status, $days, &$count) {
                foreach ($orders as $order) {
                    try {
                        $status->transition($order, OrderStatus::Delivered, null, "Otomatis diterima setelah {$days} hari dikirim");
                        $order->shipment?->forceFill(['delivered_at' => now()])->save();
                        $count++;
                    } catch (DomainRuleException) {
                    }
                }
            });

        $this->info("{$count} pesanan ditandai diterima.");

        return self::SUCCESS;
    }
}
