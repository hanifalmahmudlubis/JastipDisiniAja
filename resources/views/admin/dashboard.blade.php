@php
    $totalWeeks = array_sum(array_column($weekly, 'total'));
@endphp
<x-layouts.admin title="Dashboard Admin">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold md:text-2xl">Dashboard</h1>
            <p class="text-sm text-ink-600">Ringkasan platform per {{ \App\Support\Format::datetime(now()) }}.</p>
        </div>
    </header>

    <section aria-label="Angka utama" class="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-7">
        @foreach ($stats as $i => $stat)
            <a href="{{ route($stat['route']) }}" class="rounded-xl border border-ink-200 bg-white p-4 transition-colors hover:border-ocean-700">
                <x-icon :name="$stat['icon']" class="size-5 text-ocean-700" />
                <p class="mt-2 text-2xl font-bold tabular-nums">{{ number_format($stat['value'], 0, ',', '.') }}</p>
                <p class="text-xs text-ink-600">{{ $stat['label'] }}</p>
            </a>
        @endforeach
    </section>

    <div class="grid gap-4 lg:grid-cols-[2fr_1fr]">
        <x-bar-chart :data="$weekly" title="Order per minggu" :summary="$totalWeeks.' order dalam 8 minggu'" />

        <section class="rounded-xl bg-white p-5 border border-ink-200 ">
            <h2 class="font-bold">Order per status</h2>
            <ul class="mt-3 space-y-2">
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
