@props(['data', 'title', 'summary' => null, 'format' => 'count', 'color' => 'bg-teal-700', 'tableLabel' => 'Minggu'])
{{--
    Grafik batang satu seri (magnitudo per waktu) — dataviz: satu warna, tanpa legenda (judul menamai seri),
    batang tipis ujung membulat, garis bantu resesif, tooltip saat hover, dan tabel sebagai alternatif teks.
    $data: list<['label' => string, 'range' => string, 'total' => int]>
--}}
@php
    $fmt = fn (int $v) => $format === 'rupiah' ? \App\Support\Format::rupiahShort($v) : number_format($v, 0, ',', '.');
    $fmtFull = fn (int $v) => $format === 'rupiah' ? \App\Support\Format::rupiah($v) : number_format($v, 0, ',', '.').' order';
    $max = max(1, max(array_column($data, 'total') ?: [0]));
    $magnitude = 10 ** max(0, strlen((string) $max) - 1);
    $step = $max <= 5 ? 1 : max(1, (int) (ceil($max / 4 / $magnitude) * $magnitude));
    $top = (int) (ceil($max / $step) * $step);
    $ticks = range(0, $top, $step);
@endphp
<section {{ $attributes->merge(['class' => 'rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 animate-fade-up']) }} x-data="{ active: null }">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="font-bold">{{ $title }}</h2>
        @if ($summary) <p class="text-sm text-stone-600">{{ $summary }}</p> @endif
    </div>

    <div class="relative mt-4 h-52 pl-12" aria-hidden="true">
        @foreach ($ticks as $tick)
            <div class="absolute inset-x-0 border-t border-stone-100" style="bottom: {{ $tick / $top * 100 }}%">
                <span class="absolute -top-2 left-0 w-10 text-right text-[11px] tabular-nums text-stone-600">{{ $fmt($tick) }}</span>
            </div>
        @endforeach
        <div class="absolute inset-y-0 left-12 right-0 flex items-end gap-[2px]">
            @foreach ($data as $i => $point)
                <div class="relative flex h-full flex-1 items-end justify-center" x-on:mouseenter="active = {{ $i }}" x-on:mouseleave="active = null">
                    <div class="w-full max-w-10 origin-bottom rounded-t {{ $color }} transition-opacity duration-200 animate-grow-y"
                        style="height: {{ $point['total'] / $top * 100 }}%; animation-delay: {{ $i * 70 }}ms"
                        :class="active !== null && active !== {{ $i }} ? 'opacity-40' : ''"></div>
                    <div x-show="active === {{ $i }}" x-cloak x-transition.opacity.duration.150ms
                        class="pointer-events-none absolute z-10 mb-1 whitespace-nowrap rounded-lg bg-stone-900 px-2.5 py-1.5 text-xs text-white shadow-lg"
                        style="bottom: {{ $point['total'] / $top * 100 }}%">
                        <span class="block text-white/80">{{ $point['range'] }}</span>
                        <span class="font-bold">{{ $fmtFull($point['total']) }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    <div class="mt-2 flex gap-[2px] pl-12 text-[11px] text-stone-600" aria-hidden="true">
        @foreach ($data as $point)
            <span class="flex-1 text-center">{{ $point['label'] }}</span>
        @endforeach
    </div>

    <details class="mt-3 text-sm">
        <summary class="cursor-pointer font-medium text-teal-700">Lihat sebagai tabel</summary>
        <table class="mt-2 w-full text-left">
            <caption class="sr-only">{{ $title }}</caption>
            <thead class="text-xs text-stone-600"><tr><th class="py-1 font-semibold">{{ $tableLabel }}</th><th class="py-1 text-right font-semibold">Nilai</th></tr></thead>
            <tbody class="divide-y divide-stone-100">
                @foreach ($data as $point)
                    <tr><td class="py-1">{{ $point['range'] }}</td><td class="py-1 text-right tabular-nums">{{ $fmtFull($point['total']) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </details>
</section>
