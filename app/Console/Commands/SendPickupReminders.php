<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Notifications\PickupReminderNotification;
use Illuminate\Console\Command;

/** Pengingat ambil barang H+1 dan H+3 (PRD §5.7a). Dijalankan harian. */
class SendPickupReminders extends Command
{
    protected $signature = 'jastip:pickup-reminders';

    protected $description = 'Ingatkan pembeli untuk mengambil pesanan';

    public function handle(): int
    {
        $count = 0;

        Order::query()->where('status', OrderStatus::ReadyForPickup)->with(['shipment', 'buyer'])
            ->chunkById(100, function ($orders) use (&$count) {
                foreach ($orders as $order) {
                    $readyAt = $order->shipment?->ready_for_pickup_at;
                    if (! $readyAt) {
                        continue;
                    }
                    $days = (int) floor($readyAt->diffInDays(now()));
                    if (in_array($days, [1, 3], true)) {
                        $order->buyer->notify(new PickupReminderNotification($order, $days));
                        $count++;
                    }
                }
            });

        $this->info("{$count} pengingat dikirim.");

        return self::SUCCESS;
    }
}
