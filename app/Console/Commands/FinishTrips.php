<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\TripStatus;
use App\Models\SellerProfile;
use App\Models\Trip;
use Illuminate\Console\Command;

/** Trip yang semua pesanannya terminal → `finished`; statistik trip selesai penjual diperbarui. */
class FinishTrips extends Command
{
    protected $signature = 'jastip:finish-trips';

    protected $description = 'Tandai selesai trip yang semua pesanannya sudah tuntas';

    public function handle(): int
    {
        $terminal = [OrderStatus::Completed, OrderStatus::Refunded, OrderStatus::Cancelled];
        $count = 0;

        Trip::query()
            ->whereIn('status', [TripStatus::Closed, TripStatus::Shopping, TripStatus::Delivering])
            ->whereHas('orders')
            ->whereDoesntHave('orders', fn ($q) => $q->whereNotIn('status', $terminal))
            ->chunkById(100, function ($trips) use (&$count) {
                foreach ($trips as $trip) {
                    $trip->forceFill(['status' => TripStatus::Finished])->save();
                    SellerProfile::query()->where('user_id', $trip->seller_id)->increment('completed_trips_count');
                    $count++;
                }
            });

        $this->info("{$count} trip selesai.");

        return self::SUCCESS;
    }
}
