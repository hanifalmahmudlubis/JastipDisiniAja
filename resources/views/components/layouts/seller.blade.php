@props(['title' => null])
{{-- Layout dashboard penjual (DESIGN.md §5.7, §9). --}}
@php
    $menu = [
        ['label' => 'Ringkasan', 'icon' => 'chart-bar', 'route' => 'seller.dashboard', 'pattern' => 'seller'],
        ['label' => 'Trip', 'icon' => 'calendar', 'route' => 'seller.trips.index', 'pattern' => 'seller/trips*'],
        ['label' => 'Pesanan masuk', 'icon' => 'receipt', 'route' => 'seller.orders.index', 'pattern' => 'seller/orders*'],
        ['label' => 'Permintaan', 'icon' => 'shopping-bag', 'route' => 'seller.custom-requests.index', 'pattern' => 'seller/custom-requests*'],
        ['label' => 'Statistik', 'icon' => 'chart-bar', 'route' => 'seller.stats', 'pattern' => 'seller/stats*'],
        ['label' => 'Titik Ambil', 'icon' => 'map-pin', 'route' => 'seller.pickup-points.index', 'pattern' => 'seller/pickup-points*'],
        ['label' => 'Ulasan', 'icon' => 'star', 'route' => 'seller.reviews.index', 'pattern' => 'seller/reviews*'],
    ];
@endphp
<x-app-layout :title="$title">
    <div class="md:grid md:grid-cols-[13rem_1fr] md:gap-8">
        <nav aria-label="Menu penjual" class="-mx-4 mb-4 overflow-x-auto px-4 md:mx-0 md:mb-0 md:px-0">
            <p class="mb-2 hidden text-xs font-semibold text-stone-600 md:block">{{ auth()->user()->sellerProfile?->shop_name }}</p>
            <ul class="flex gap-2 md:flex-col md:gap-1">
                @foreach ($menu as $item)
                    @php($active = request()->is($item['pattern']))
                    <li>
                        <a href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}" @if ($active) aria-current="page" @endif
                            class="flex h-11 items-center gap-2 whitespace-nowrap rounded-xl px-3 text-sm font-semibold transition-all duration-200 {{ $active ? 'bg-gradient-to-r from-teal-700 to-cyan-700 text-white shadow-md shadow-teal-700/20' : 'bg-white/70 text-stone-700 ring-1 ring-stone-200 hover:-translate-y-0.5 hover:ring-teal-700/40 md:bg-transparent md:ring-0 md:hover:translate-x-1 md:hover:translate-y-0' }}">
                            <x-icon :name="$item['icon']" class="size-5" />
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
        <div class="space-y-6 stagger">
            {{ $slot }}
        </div>
    </div>
</x-app-layout>
