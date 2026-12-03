<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Provinsi + kab/kota dari dataset kode wilayah Kemendagri (database/data/*.csv).
 * Idempoten: upsert berdasarkan `code`.
 */
class CitySeeder extends Seeder
{
    public function run(): void
    {
        $provinces = [];
        foreach ($this->readCsv(database_path('data/provinces.csv')) as [$code, $name]) {
            $provinces[$code] = $this->titleCase($name);
        }

        $rows = [];
        foreach ($this->readCsv(database_path('data/regencies.csv')) as [$code, $provinceCode, $name]) {
            $isCity = str_starts_with($name, 'KOTA ');
            $base = $this->titleCase(preg_replace('/^(KABUPATEN|KOTA)\s+/', '', $name));

            $rows[] = [
                'code' => substr($code, 0, 2).'.'.substr($code, 2),
                'province_code' => $provinceCode,
                'province_name' => $provinces[$provinceCode] ?? $provinceCode,
                'name' => ($isCity ? 'Kota ' : 'Kab. ').$base,
                'type' => $isCity ? 'kota' : 'kabupaten',
            ];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('cities')->upsert($chunk, ['code'], ['province_code', 'province_name', 'name', 'type']);
        }
    }

    /** @return \Generator<int, list<string>> */
    private function readCsv(string $path): \Generator
    {
        $handle = fopen($path, 'r');
        while (($row = fgetcsv($handle, escape: '\\')) !== false) {
            if ($row === [null] || $row[0] === '') {
                continue;
            }
            yield array_map('trim', $row);
        }
        fclose($handle);
    }

    /** "SUMATERA UTARA" → "Sumatera Utara", "DKI JAKARTA" → "DKI Jakarta". */
    private function titleCase(string $value): string
    {
        $title = Str::title(Str::lower($value));

        return preg_replace_callback('/\b(Dki|Di)\b/', fn ($m) => strtoupper($m[1]), $title);
    }
}
