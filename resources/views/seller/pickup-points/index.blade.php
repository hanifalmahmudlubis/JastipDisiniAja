<x-layouts.seller title="Titik ambil">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold md:text-2xl">Titik ambil</h1>
            <p class="text-sm text-stone-600">Tempat pembeli mengambil barang bila memilih "Ambil di tempat".</p>
        </div>
        <x-button :href="route('seller.pickup-points.create')"><x-icon name="plus" class="size-5" /> Tambah titik</x-button>
    </header>

    @if ($points->isEmpty())
        <x-empty-state icon="map-pin" title="Belum ada titik ambil" description="Tambahkan rumah, kantor, atau tempat janjian yang aman." />
    @else
        <ul class="grid gap-3 sm:grid-cols-2">
            @foreach ($points as $point)
                <li class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-200 {{ $point->is_active ? '' : 'opacity-60' }}">
                    <div class="flex items-start justify-between gap-2">
                        <p class="font-semibold">{{ $point->name }}</p>
                        @unless ($point->is_active) <span class="rounded-full bg-stone-100 px-2 py-0.5 text-xs font-semibold text-stone-700">Nonaktif</span> @endunless
                    </div>
                    <p class="mt-1 text-sm text-stone-600">{{ $point->address }}, {{ $point->city->name }}</p>
                    @if ($point->landmark_note) <p class="text-sm text-stone-600">Patokan: {{ $point->landmark_note }}</p> @endif
                    @if ($point->opening_hours) <p class="text-sm text-stone-600">Jam: {{ $point->opening_hours }}</p> @endif
                    <div class="mt-3 flex gap-2">
                        <x-button :href="route('seller.pickup-points.edit', $point)" variant="secondary" size="sm">Ubah</x-button>
                        <form method="POST" action="{{ route('seller.pickup-points.destroy', $point) }}">
                            @csrf @method('DELETE')
                            <x-button variant="ghost" size="sm" class="text-red-700">Hapus</x-button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.seller>
