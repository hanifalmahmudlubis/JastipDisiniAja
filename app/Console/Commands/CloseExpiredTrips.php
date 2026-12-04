<?php

namespace App\Console\Commands;

use App\Enums\TripStatus;
use App\Models\Trip;
use Illuminate\Console\Command;

/**
 * Trip `open` yang lewat `close_order_at` → `closed` (PRD §5.3).
 */
class CloseExpiredTrips extends Command
{
    protected $signature = 'jastip:close-expired-trips';

    protected $description = 'Tutup order trip yang melewati waktu tutup';

    public function handle(): int
    {
        $count = Trip::query()
            ->where('status', TripStatus::Open)
            ->where('close_order_at', '<=', now())
            ->update(['status' => TripStatus::Closed->value, 'updated_at' => now()]);

        $this->info("{$count} trip ditutup.");

        return self::SUCCESS;
    }
}
