<?php

namespace App\Support;

/**
 * Warna bergiliran yang stabil per nama (kota/kategori) — DESIGN.md revisi `chip-*`.
 * String kelas ditulis utuh agar terdeteksi oleh Tailwind JIT (lihat tailwind.config.js content).
 */
class Palette
{
    private const CHIPS = [
        'bg-ocean-100 text-ocean-800 ring-ocean-700/20',
        'bg-ocean-100 text-ocean-800 ring-ocean-700/20',
        'bg-bloom-100 text-bloom-800 ring-bloom-700/20',
        'bg-bloom-100 text-bloom-800 ring-bloom-700/20',
        'bg-sun-100 text-sun-800 ring-sun-700/20',
        'bg-sun-100 text-sun-800 ring-sun-700/20',
        'bg-bloom-100 text-bloom-800 ring-bloom-700/20',
        'bg-sun-100 text-sun-800 ring-sun-700/20',
    ];

    /**
     * Latar solid di belakang teks putih (revisi UI tenang 4 Des 2026) — tetap dipakai lewat bg-gradient-*
     * dengan warna awal = akhir agar view lama tidak perlu diubah. Hanya shade 700 (kontras ≥ 4.5:1).
     */
    private const GRADIENTS = [
        'from-ocean-700 to-ocean-700',
        'from-ocean-700 to-ocean-700',
        'from-bloom-700 to-bloom-700',
        'from-ocean-700 to-ocean-700',
        'from-ocean-700 to-ocean-700',
        'from-ocean-700 to-ocean-700',
        'from-bloom-700 to-bloom-700',
        'from-ink-700 to-ink-700',
    ];

    public static function chip(string $name): string
    {
        return self::CHIPS[self::index($name, count(self::CHIPS))];
    }

    public static function gradient(string $name): string
    {
        return self::GRADIENTS[self::index($name, count(self::GRADIENTS))];
    }

    /** Kode 3 huruf ala kode bandara untuk kartu tiket (kota besar memakai kode bandaranya). */
    private const CODES = [
        'medan' => 'KNO', 'bandung' => 'BDO', 'yogyakarta' => 'JOG', 'denpasar' => 'DPS', 'badung' => 'DPS',
        'jakarta' => 'CGK', 'surabaya' => 'SUB', 'malang' => 'MLG', 'makassar' => 'UPG', 'semarang' => 'SRG',
        'palembang' => 'PLM', 'pekanbaru' => 'PKU', 'padang' => 'PDG', 'balikpapan' => 'BPN', 'manado' => 'MDC',
        'mataram' => 'LOP', 'surakarta' => 'SOC', 'batam' => 'BTH', 'pontianak' => 'PNK', 'banjarmasin' => 'BDJ',
        'jayapura' => 'DJJ', 'kupang' => 'KOE', 'ambon' => 'AMQ', 'banda aceh' => 'BTJ', 'bandar lampung' => 'TKG',
        'samarinda' => 'AAP', 'jambi' => 'DJB', 'bengkulu' => 'BKS', 'kendari' => 'KDI', 'palu' => 'PLW',
    ];

    public static function code(?string $name): string
    {
        $short = mb_strtolower(self::shortCity($name));
        foreach (self::CODES as $city => $code) {
            if (str_starts_with($short, $city)) {
                return $code;
            }
        }

        return mb_strtoupper(mb_substr(preg_replace('/[^\p{L}]/u', '', $short) ?: '???', 0, 3));
    }

    /** Nama kota tanpa awalan "Kota "/"Kab." untuk tampilan ringkas. */
    public static function shortCity(?string $name): string
    {
        return trim((string) preg_replace('/^(Kota|Kab\.)\s+/u', '', (string) $name));
    }

    private static function index(string $name, int $size): int
    {
        return crc32(mb_strtolower(self::shortCity($name))) % $size;
    }
}
