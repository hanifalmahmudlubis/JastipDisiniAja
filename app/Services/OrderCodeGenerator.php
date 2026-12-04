<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Kode order JT-YYYYMMDD-NNNN berurutan per hari (tanggal WIB).
 *
 * Satu pernyataan atomik (upsert + LAST_INSERT_ID) — tanpa pola INSERT IGNORE lalu
 * SELECT … FOR UPDATE yang bisa deadlock saat dua checkout berjalan bersamaan (review Sprint 3).
 */
class OrderCodeGenerator
{
    public function next(): string
    {
        $date = now()->setTimezone(config('app.display_timezone'))->toDateString();

        DB::statement(
            'INSERT INTO order_sequences (`date`, last_number) VALUES (?, LAST_INSERT_ID(1))
             ON DUPLICATE KEY UPDATE last_number = LAST_INSERT_ID(last_number + 1)',
            [$date]
        );
        $number = (int) DB::selectOne('SELECT LAST_INSERT_ID() AS n')->n;

        return sprintf('JT-%s-%04d', str_replace('-', '', $date), $number);
    }
}
