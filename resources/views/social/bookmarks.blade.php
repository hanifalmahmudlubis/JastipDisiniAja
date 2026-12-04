<x-app-layout title="Trip disimpan">
    <h1 class="text-xl font-bold md:text-2xl">Trip yang kamu simpan</h1>
    @if ($trips->isEmpty())
        <x-empty-state icon="heart" title="Belum ada trip disimpan" class="mt-6" description="Tekan ikon hati di detail trip untuk menyimpannya. Kami ingatkan sebelum order ditutup." action-label="Cari trip" :action-href="route('trips.index')" />
    @else
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 stagger">
            @foreach ($trips as $trip) <x-trip-card :trip="$trip" /> @endforeach
        </div>
    @endif
</x-app-layout>
