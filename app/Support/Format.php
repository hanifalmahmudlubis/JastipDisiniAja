<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Format tampilan: rupiah & waktu Asia/Jakarta (DESIGN.md §8). Data tetap UTC di DB.
 */
class Format
{
    public static function rupiah(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';

        return $sign.'Rp'.number_format(abs($amount), 0, ',', '.');
    }

    /** Ringkas untuk kartu produk: Rp85rb, Rp1,2jt (DESIGN.md §5.2). */
    public static function rupiahShort(int $amount): string
    {
        if ($amount >= 1_000_000) {
            // Dipotong ke bawah (1.250.000 → 1,2jt), tidak dibulatkan ke atas.
            $value = rtrim(rtrim(number_format(floor($amount / 100_000) / 10, 1, ',', '.'), '0'), ',');

            return "Rp{$value}jt";
        }

        if ($amount >= 1_000) {
            return 'Rp'.floor($amount / 1000).'rb';
        }

        return 'Rp'.$amount;
    }

    /** 10 Jan 2027 */
    public static function date(CarbonInterface|string|null $value): string
    {
        $date = self::toLocal($value);

        return $date ? $date->translatedFormat('j M Y') : '-';
    }

    /** 10 Jan 2027 14:00 WIB */
    public static function datetime(CarbonInterface|string|null $value): string
    {
        $date = self::toLocal($value);

        return $date ? $date->translatedFormat('j M Y H:i').' WIB' : '-';
    }

    /** 14:00 */
    public static function time(CarbonInterface|string|null $value): string
    {
        $date = self::toLocal($value);

        return $date ? $date->format('H:i') : '-';
    }

    public static function toLocal(CarbonInterface|string|null $value): ?CarbonInterface
    {
        if ($value === null || $value === '') {
            return null;
        }

        $date = $value instanceof CarbonInterface ? $value->copy() : Carbon::parse($value, 'UTC');

        return $date->setTimezone(config('app.display_timezone', 'Asia/Jakarta'))->locale('id');
    }
}
