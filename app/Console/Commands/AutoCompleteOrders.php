<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Exceptions\DomainRuleException;
use App\Models\Order;
use App\Models\Setting;
use App\Services\OrderStatusService;
use Illuminate\Console\Command;

/** `delivered` melewati batas komplain (default 2 hari) tanpa sengketa → `completed` (desain §5.6). */
class AutoCompleteOrders extends Command
{
    protected $signature = 'jastip:auto-complete';

    protected $description = 'Selesaikan otomatis pesanan yang lewat batas komplain';

    public function handle(OrderStatusService $status): int
    {
        $days = Setting::int('complaint_window_days', 2);
        $count = 0;

        Order::query()->where('status', OrderStatus::Delivered)->where('delivered_at', '<=', now()->subDays($days))
            ->whereDoesntHave('dispute')
            ->chunkById(100, function ($orders) use ($status, &$count) {
                foreach ($orders as $order) {
                    try {
                        $status->transition($order, OrderStatus::Completed, null, 'Otomatis selesai setelah batas komplain');
                        $count++;
                    } catch (DomainRuleException) {
                    }
                }
            });

        $this->info("{$count} pesanan selesai.");

        return self::SUCCESS;
    }
}
