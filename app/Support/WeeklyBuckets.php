<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Mengelompokkan data per minggu (Senin–Minggu, WIB) untuk N minggu terakhir, termasuk minggu kosong.
 */
class WeeklyBuckets
{
    public static function start(int $weeks): CarbonImmutable
    {
        return CarbonImmutable::now(config('app.display_timezone', 'Asia/Jakarta'))->startOfWeek()->subWeeks($weeks - 1);
    }

    /**
     * @param  Collection<int, array{0: mixed, 1: int}>  $rows  [created_at (UTC), nilai]
     * @return list<array{label: string, range: string, total: int}>
     */
    public static function sum(Collection $rows, int $weeks): array
    {
        $tz = config('app.display_timezone', 'Asia/Jakarta');
        $start = self::start($weeks);
        $totals = array_fill(0, $weeks, 0);

        foreach ($rows as [$at, $value]) {
            $index = (int) floor($start->diffInDays(CarbonImmutable::parse($at)->setTimezone($tz), false) / 7);
            if ($index >= 0 && $index < $weeks) {
                $totals[$index] += (int) $value;
            }
        }

        return collect($totals)->map(fn ($total, $i) => [
            'label' => $start->addWeeks($i)->translatedFormat('j M'),
            'range' => $start->addWeeks($i)->translatedFormat('j M').' – '.$start->addWeeks($i)->endOfWeek()->translatedFormat('j M Y'),
            'total' => $total,
        ])->all();
    }
}
