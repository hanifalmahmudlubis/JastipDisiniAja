@php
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
        <x-bar-chart :data="$weekly" title="Order per minggu" :summary="$totalWeeks.' order dalam 8 minggu'" />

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
