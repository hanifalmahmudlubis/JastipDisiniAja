<x-app-layout title="Akun saya">
    <h1 class="text-xl font-bold md:text-2xl">Halo, {{ auth()->user()->name }}</h1>
    <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4 stagger">
        @foreach ([
            ['route' => 'orders.index', 'icon' => 'receipt', 'label' => 'Pesanan saya', 'gradient' => 'from-teal-700 to-cyan-800'],
            ['route' => 'cart', 'icon' => 'shopping-bag', 'label' => 'Keranjang', 'gradient' => 'from-violet-700 to-fuchsia-700'],
            ['route' => 'addresses.index', 'icon' => 'map-pin', 'label' => 'Buku alamat', 'gradient' => 'from-rose-700 to-orange-800'],
            ['route' => 'trips.index', 'icon' => 'magnifying-glass', 'label' => 'Cari trip', 'gradient' => 'from-sky-700 to-indigo-700'],
        ] as $card)
            <a href="{{ route($card['route']) }}" class="group relative overflow-hidden rounded-2xl bg-gradient-to-br {{ $card['gradient'] }} p-5 text-white shadow-lg transition-all duration-300 hover:-translate-y-1 hover:shadow-xl">
                <span aria-hidden="true" class="absolute -right-6 -top-6 size-24 rounded-full bg-white/15 transition-transform duration-500 group-hover:scale-150"></span>
                <x-icon :name="$card['icon']" class="relative size-7" />
                <p class="relative mt-4 font-bold">{{ $card['label'] }}</p>
            </a>
        @endforeach
    </div>
</x-app-layout>
