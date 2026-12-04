@php
    $max = max(1, max(array_column($weekly, 'total')));
    // Skala sumbu: kelipatan "rapi" agar garis bantu mudah dibaca.
    $step = $max <= 5 ? 1 : ($max <= 20 ? 5 : ($max <= 100 ? 20 : 10 ** (strlen((string) $max) - 1)));
    $top = (int) (ceil($max / $step) * $step);
    $ticks = range(0, $top, $step);
    $totalWeeks = array_sum(array_column($weekly, 'total'));
    $gradients = ['from-teal-700 to-cyan-700', 'from-violet-700 to-fuchsia-700', 'from-cyan-700 to-sky-700', 'from-amber-700 to-orange-700', 'from-rose-700 to-red-700', 'from-red-700 to-rose-800', 'from-fuchsia-700 to-violet-800'];
@endphp
<x-layouts.admin title="Dashboard Admin">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold md:text-2xl">Dashboard</h1>
            <p class="text-sm text-stone-600">Ringkasan platform per {{ \App\Support\Format::datetime(now()) }}.</p>
        </div>
        <x-button :href="route('admin.2fa.recovery')" variant="ghost" size="sm"><x-icon name="shield-check" class="size-4" /> Recovery code 2FA</x-button>
    </header>

    <section aria-label="Angka utama" class="stagger grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-7">
        @foreach ($stats as $i => $stat)
            <a href="{{ route($stat['route']) }}" class="group relative overflow-hidden rounded-2xl bg-gradient-to-br {{ $gradients[$i % count($gradients)] }} p-4 text-white shadow-md transition-all duration-300 hover:-translate-y-1 hover:shadow-xl">
                <span aria-hidden="true" class="absolute -right-4 -top-4 size-16 rounded-full bg-white/15 transition-transform duration-500 group-hover:scale-150"></span>
                <x-icon :name="$stat['icon']" class="relative size-5 opacity-90" />
                <p class="relative mt-3 text-2xl font-extrabold tabular-nums">{{ number_format($stat['value'], 0, ',', '.') }}</p>
                <p class="relative text-xs font-semibold text-white/90">{{ $stat['label'] }}</p>
            </a>
        @endforeach
    </section>

    <div class="grid gap-4 lg:grid-cols-[2fr_1fr]">
        {{-- Grafik batang satu seri (magnitudo per waktu) — satu warna, tanpa legenda; judul menamai serinya. --}}
        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 animate-fade-up" x-data="{ active: null }">
            <div class="flex items-baseline justify-between gap-3">
                <h2 class="font-bold">Order per minggu</h2>
                <p class="text-sm text-stone-600">{{ $totalWeeks }} order dalam 8 minggu</p>
            </div>

            <div class="relative mt-4 h-56 pl-8" aria-hidden="true">
                {{-- Garis bantu & label sumbu Y (resesif) --}}
                @foreach ($ticks as $tick)
                    <div class="absolute inset-x-0 border-t border-stone-100" style="bottom: {{ $tick / $top * 100 }}%">
                        <span class="absolute -top-2 left-0 w-6 text-right text-[11px] tabular-nums text-stone-600">{{ $tick }}</span>
                    </div>
                @endforeach

                <div class="absolute inset-y-0 left-8 right-0 flex items-end gap-[2px]">
                    @foreach ($weekly as $i => $week)
                        <div class="relative flex h-full flex-1 items-end justify-center"
                            x-on:mouseenter="active = {{ $i }}" x-on:mouseleave="active = null">
                            <div class="w-full max-w-10 origin-bottom rounded-t bg-teal-700 transition-[opacity,transform] duration-200 animate-grow-y"
                                style="height: {{ $week['total'] / $top * 100 }}%; animation-delay: {{ $i * 70 }}ms"
                                :class="active !== null && active !== {{ $i }} ? 'opacity-40' : ''"></div>
                            <div x-show="active === {{ $i }}" x-cloak x-transition.opacity.duration.150ms
                                class="pointer-events-none absolute bottom-full z-10 mb-1 whitespace-nowrap rounded-lg bg-stone-900 px-2.5 py-1.5 text-xs text-white shadow-lg"
                                style="bottom: {{ $week['total'] / $top * 100 }}%">
                                <span class="block text-white/80">{{ $week['range'] }}</span>
                                <span class="font-bold">{{ $week['total'] }} order</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="mt-2 flex gap-[2px] pl-8 text-[11px] text-stone-600" aria-hidden="true">
                @foreach ($weekly as $week)
                    <span class="flex-1 text-center">{{ $week['label'] }}</span>
                @endforeach
            </div>

            <details class="mt-3 text-sm">
                <summary class="cursor-pointer font-medium text-teal-700">Lihat sebagai tabel</summary>
                <table class="mt-2 w-full text-left">
                    <thead class="text-xs text-stone-600"><tr><th class="py-1 font-semibold">Minggu</th><th class="py-1 text-right font-semibold">Order</th></tr></thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($weekly as $week)
                            <tr><td class="py-1">{{ $week['range'] }}</td><td class="py-1 text-right tabular-nums">{{ $week['total'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 animate-fade-up [animation-delay:120ms]">
            <h2 class="font-bold">Order per status</h2>
            <ul class="stagger mt-3 space-y-2">
                @foreach ($byStatus as $row)
                    <li class="flex items-center justify-between gap-2 text-sm">
                        <x-status-badge :status="$row['status']" />
                        <span class="font-semibold tabular-nums">{{ number_format($row['total'], 0, ',', '.') }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-layouts.admin>
