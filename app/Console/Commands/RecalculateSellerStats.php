<?php

namespace App\Console\Commands;

use App\Enums\VerificationStatus;
use App\Models\SellerProfile;
use App\Services\SellerStatsService;
use Illuminate\Console\Command;

/**
 * Hitung ulang statistik penjual & badge "Jastiper Terpercaya" (harian).
 */
class RecalculateSellerStats extends Command
{
    protected $signature = 'jastip:recalculate-seller-stats';

    protected $description = 'Hitung ulang order selesai, tingkat sengketa, waktu respons, dan badge terpercaya penjual';

    public function handle(SellerStatsService $stats): int
    {
        $count = 0;
        SellerProfile::query()->where('verification_status', VerificationStatus::Approved)
            ->chunkById(100, function ($profiles) use ($stats, &$count) {
                foreach ($profiles as $profile) {
                    $stats->recalculate($profile);
                    $count++;
                }
            });

        $this->info("{$count} profil penjual diperbarui.");

        return self::SUCCESS;
    }
}
