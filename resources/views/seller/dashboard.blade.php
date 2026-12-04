<x-layouts.seller title="Dashboard Penjual">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold md:text-2xl">Dashboard Penjual</h1>
            <p class="text-sm text-stone-600">Halo, {{ $profile?->shop_name }}. Ini yang perlu kamu kerjakan hari ini.</p>
        </div>
        <x-button :href="route('seller.trips.create')"><x-icon name="plus" class="size-5" /> Buat Trip</x-button>
    </header>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($cards as $i => $card)
            <a href="{{ route('seller.orders.index', ['status' => $card['status']->value]) }}"
                class="group relative overflow-hidden rounded-2xl bg-gradient-to-br {{ $card['gradient'] }} p-4 text-white shadow-lg transition-all duration-300 hover:-translate-y-1 hover:shadow-xl animate-fade-up"
                style="animation-delay: {{ $i * 80 }}ms">
                <span aria-hidden="true" class="absolute -right-6 -top-6 size-24 rounded-full bg-white/15 transition-transform duration-500 group-hover:scale-150"></span>
                <x-icon :name="$card['icon']" class="relative size-6 opacity-90" />
                <p class="relative mt-3 text-3xl font-extrabold tabular-nums">{{ $card['count'] }}</p>
                <p class="relative text-sm font-semibold text-white/95">{{ $card['label'] }}</p>
            </a>
        @endforeach
    </div>

    <section class="space-y-3">
        <h2 class="text-lg font-bold">Trip aktif</h2>
        @forelse ($activeTrips as $trip)
            @php
                $quota = (int) $trip->products_sum_quota;
                $sold = (int) $trip->products_sum_sold_count;
                $pct = $quota > 0 ? min(100, (int) round($sold / $quota * 100)) : 0;
            @endphp
            <a href="{{ route('seller.trips.show', $trip) }}" class="block rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-semibold">{{ $trip->title }}</p>
                    <x-status-badge :status="$trip->status" />
                </div>
                <p class="text-sm text-stone-600">Ke {{ $trip->destinationCity->name }} · {{ $trip->active_orders_count }} pesanan</p>
                <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-stone-100" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Kuota terisi">
                    <div class="h-full rounded-full bg-gradient-to-r from-teal-600 via-cyan-600 to-violet-600 transition-all duration-1000 ease-out" style="width: {{ $pct }}%"></div>
                </div>
                <p class="mt-1 text-xs text-stone-600">{{ $sold }} dari {{ $quota }} kuota barang terisi ({{ $pct }}%)</p>
            </a>
        @empty
            <x-empty-state icon="calendar" title="Belum ada trip aktif" description="Buat trip, isi produk, lalu publikasikan supaya pembeli bisa menitip."
                action-label="Buat Trip" :action-href="route('seller.trips.create')" />
        @endforelse
    </section>
</x-layouts.seller>
