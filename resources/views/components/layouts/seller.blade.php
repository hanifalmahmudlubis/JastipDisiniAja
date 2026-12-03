@props(['title' => null])
{{-- Layout dashboard penjual (DESIGN.md §5.7, §9). --}}
@php
    $menu = [
        ['label' => 'Ringkasan', 'icon' => 'chart-bar', 'route' => 'seller.dashboard', 'pattern' => 'seller'],
        ['label' => 'Trip', 'icon' => 'calendar', 'route' => 'seller.dashboard', 'pattern' => 'seller/trips*'],
        ['label' => 'Pesanan masuk', 'icon' => 'receipt', 'route' => 'seller.dashboard', 'pattern' => 'seller/orders*'],
        ['label' => 'Titik Ambil', 'icon' => 'map-pin', 'route' => 'seller.dashboard', 'pattern' => 'seller/pickup-points*'],
        ['label' => 'Ulasan', 'icon' => 'star', 'route' => 'seller.dashboard', 'pattern' => 'seller/reviews*'],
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
                            class="flex h-11 items-center gap-2 whitespace-nowrap rounded-lg px-3 text-sm font-medium {{ $active ? 'bg-teal-50 text-teal-700' : 'text-stone-700 hover:bg-stone-100' }}">
                            <x-icon :name="$item['icon']" class="size-5" />
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
        <div class="space-y-6">
            {{ $slot }}
        </div>
    </div>
</x-app-layout>
