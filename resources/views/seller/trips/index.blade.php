<x-layouts.seller title="Trip saya">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold md:text-2xl">Trip saya</h1>
            <p class="text-sm text-stone-600">Umumkan perjalanan, isi produk, lalu publikasikan supaya bisa dipesan.</p>
        </div>
        <x-button :href="route('seller.trips.create')"><x-icon name="plus" class="size-5" /> Buat trip</x-button>
    </header>

    @if ($trips->isEmpty())
        <x-empty-state icon="calendar" title="Belum ada trip"
            description="Mau ke kota mana dalam waktu dekat? Buat trip pertamamu."
            action-label="Buat trip" :action-href="route('seller.trips.create')" />
    @else
        <ul class="space-y-3">
            @foreach ($trips as $trip)
                <li>
                    <a href="{{ route('seller.trips.show', $trip) }}" class="flex flex-col gap-2 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-200 hover:ring-teal-700/40 sm:flex-row sm:items-center">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold">{{ $trip->title }}</p>
                            <p class="text-sm text-stone-600">
                                {{ $trip->originCity->name }} → {{ $trip->destinationCity->name }},
                                {{ \App\Support\Format::date($trip->depart_date) }}–{{ \App\Support\Format::date($trip->return_date) }}
                            </p>
                        </div>
                        <div class="flex items-center gap-3 text-sm text-stone-600">
                            <span>{{ $trip->products_count }} produk</span>
                            <span>{{ $trip->orders_count }} pesanan</span>
                            <x-status-badge :status="$trip->status" />
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
        {{ $trips->links() }}
    @endif
</x-layouts.seller>
