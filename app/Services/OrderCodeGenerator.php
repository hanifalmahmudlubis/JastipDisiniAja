<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Kode order JT-YYYYMMDD-NNNN berurutan per hari (tanggal WIB).
 *
 * Satu pernyataan atomik per driver — tanpa pola INSERT IGNORE lalu SELECT … FOR UPDATE
 * yang bisa deadlock saat dua checkout berjalan bersamaan (review Sprint 3):
 * - SQLite (default): upsert ON CONFLICT … RETURNING (SQLite ≥ 3.35; penulis tunggal = atomik).
 * - MySQL/MariaDB: upsert ON DUPLICATE KEY + LAST_INSERT_ID (nilai per koneksi).
 */
class OrderCodeGenerator
{
    public function next(): string
    {
        $date = now()->setTimezone(config('app.display_timezone'))->toDateString();

        $number = DB::getDriverName() === 'sqlite'
            ? $this->nextSqlite($date)
            : $this->nextMysql($date);

        return sprintf('JT-%s-%04d', str_replace('-', '', $date), $number);
    }

    private function nextSqlite(string $date): int
    {
        return (int) DB::selectOne(
            'INSERT INTO order_sequences ("date", last_number) VALUES (?, 1)
             ON CONFLICT("date") DO UPDATE SET last_number = last_number + 1
             RETURNING last_number AS n',
            [$date]
        )->n;
    }

    private function nextMysql(string $date): int
    {
        DB::statement(
            'INSERT INTO order_sequences (`date`, last_number) VALUES (?, LAST_INSERT_ID(1))
             ON DUPLICATE KEY UPDATE last_number = LAST_INSERT_ID(last_number + 1)',
            [$date]
        );

        return (int) DB::selectOne('SELECT LAST_INSERT_ID() AS n')->n;
    }
}
