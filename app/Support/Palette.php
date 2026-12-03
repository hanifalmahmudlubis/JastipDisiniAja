<?php

namespace App\Support;

/**
 * Warna bergiliran yang stabil per nama (kota/kategori) — DESIGN.md revisi `chip-*`.
 * String kelas ditulis utuh agar terdeteksi oleh Tailwind JIT (lihat tailwind.config.js content).
 */
class Palette
{
    private const CHIPS = [
        'bg-teal-100 text-teal-800 ring-teal-700/20',
        'bg-sky-100 text-sky-800 ring-sky-700/20',
        'bg-violet-100 text-violet-800 ring-violet-700/20',
        'bg-fuchsia-100 text-fuchsia-800 ring-fuchsia-700/20',
        'bg-amber-100 text-amber-800 ring-amber-700/20',
        'bg-lime-100 text-lime-800 ring-lime-700/20',
        'bg-rose-100 text-rose-800 ring-rose-700/20',
        'bg-orange-100 text-orange-800 ring-orange-700/20',
    ];

    /**
     * Gradasi di belakang teks putih — hanya stop 700/800 agar kontras ≥ 4.5:1 (WCAG AA, DESIGN.md revisi).
     */
    private const GRADIENTS = [
        'from-teal-700 to-cyan-800',
        'from-sky-700 to-indigo-700',
        'from-violet-700 to-fuchsia-700',
        'from-fuchsia-700 to-rose-700',
        'from-amber-700 to-orange-800',
        'from-emerald-700 to-teal-800',
        'from-rose-700 to-orange-800',
        'from-orange-700 to-red-800',
    ];

    public static function chip(string $name): string
    {
        return self::CHIPS[self::index($name, count(self::CHIPS))];
    }

    public static function gradient(string $name): string
    {
        return self::GRADIENTS[self::index($name, count(self::GRADIENTS))];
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
