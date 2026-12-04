@php
    use App\Services\SellerStatsService as Stats;
    $tiles = [
        ['label' => 'Order (8 minggu)', 'value' => number_format($totals['orders'], 0, ',', '.'), 'gradient' => 'from-teal-700 to-cyan-700'],
        ['label' => 'Omzet barang + fee', 'value' => \App\Support\Format::rupiahShort($totals['gross']), 'gradient' => 'from-violet-700 to-fuchsia-700'],
        ['label' => 'Pendapatan fee', 'value' => \App\Support\Format::rupiahShort($totals['fee']), 'gradient' => 'from-amber-700 to-orange-700'],
        ['label' => 'Tingkat selesai', 'value' => $completionRate === null ? '—' : number_format($completionRate * 100, 1, ',', '.').'%', 'gradient' => 'from-cyan-700 to-sky-700'],
        ['label' => 'Median balas chat', 'value' => $responseMinutes === null ? '—' : ($responseMinutes < 60 ? $responseMinutes.' mnt' : round($responseMinutes / 60, 1).' jam'), 'gradient' => 'from-rose-700 to-red-700'],
    ];
@endphp
<x-layouts.seller title="Statistik">
    <header>
        <h1 class="text-xl font-bold md:text-2xl">Statistik toko</h1>
        <p class="text-sm text-stone-600">Order yang sudah dibayar dalam 8 minggu terakhir (WIB). Order yang direfund tidak dihitung sebagai pendapatan.</p>
    </header>

    <section aria-label="Angka utama" class="stagger grid grid-cols-2 gap-3 md:grid-cols-5">
        @foreach ($tiles as $tile)
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br {{ $tile['gradient'] }} p-4 text-white shadow-md transition-transform duration-300 hover:-translate-y-1">
                <span aria-hidden="true" class="absolute -right-4 -top-4 size-16 rounded-full bg-white/15"></span>
                <p class="relative text-2xl font-extrabold tabular-nums">{{ $tile['value'] }}</p>
                <p class="relative text-xs font-semibold text-white/90">{{ $tile['label'] }}</p>
            </div>
        @endforeach
    </section>

    {{-- Dua besaran berbeda skala → dua grafik terpisah, bukan satu grafik dua sumbu. --}}
    <div class="grid gap-4 lg:grid-cols-2">
        <x-bar-chart :data="$ordersWeekly" title="Order per minggu" :summary="$totals['orders'].' order'" />
        <x-bar-chart :data="$feeWeekly" title="Pendapatan fee per minggu" format="rupiah" color="bg-violet-700" :summary="\App\Support\Format::rupiah($totals['fee'])" />
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
            <h2 class="font-bold">Produk terlaris</h2>
            @if ($topProducts->isEmpty())
                <p class="mt-2 text-sm text-stone-600">Belum ada penjualan.</p>
            @else
                @php($maxQty = max(1, (int) $topProducts->max('qty')))
                <ol class="stagger mt-3 space-y-3">
                    @foreach ($topProducts as $i => $row)
                        <li class="text-sm">
                            <div class="flex justify-between gap-2"><span class="font-semibold">{{ $i + 1 }}. {{ $row->name }}</span><span class="tabular-nums">{{ $row->qty }} pcs · {{ $row->orders }} order</span></div>
                            <div class="mt-1 h-2 overflow-hidden rounded-full bg-stone-100" aria-hidden="true">
                                <div class="h-full origin-left rounded-full bg-teal-700 animate-grow-x" style="width: {{ $row->qty / $maxQty * 100 }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
            <h2 class="font-bold">Badge Jastiper Terpercaya</h2>
            @if ($profile?->is_trusted)
                <p class="mt-2 inline-flex rounded-full bg-gradient-to-r from-violet-700 to-fuchsia-700 px-3 py-1 text-sm font-semibold text-white">Kamu sudah Jastiper Terpercaya</p>
            @else
                <p class="mt-1 text-sm text-stone-600">Dihitung ulang setiap hari. Syaratnya:</p>
            @endif
            <ul class="mt-3 space-y-2 text-sm">
                @foreach ([
                    ['Rating ≥ '.Stats::TRUSTED_MIN_RATING, number_format((float) $profile?->rating_avg, 1), (float) $profile?->rating_avg >= Stats::TRUSTED_MIN_RATING],
                    ['≥ '.Stats::TRUSTED_MIN_COMPLETED.' order selesai', (int) $profile?->completed_orders_count, (int) $profile?->completed_orders_count >= Stats::TRUSTED_MIN_COMPLETED],
                    ['Sengketa < '.(Stats::TRUSTED_MAX_DISPUTE_RATE * 100).'%', number_format((float) $profile?->dispute_rate * 100, 1, ',', '.').'%', (float) $profile?->dispute_rate < Stats::TRUSTED_MAX_DISPUTE_RATE],
                ] as [$rule, $current, $ok])
                    <li class="flex items-center justify-between gap-2">
                        <span class="flex items-center gap-2">
                            <x-icon :name="$ok ? 'check' : 'clock'" class="size-5 {{ $ok ? 'text-green-700' : 'text-amber-700' }}" />
                            {{ $rule }}
                        </span>
                        <span class="font-semibold tabular-nums">{{ $current }} <span class="sr-only">{{ $ok ? 'terpenuhi' : 'belum terpenuhi' }}</span></span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-layouts.seller>
