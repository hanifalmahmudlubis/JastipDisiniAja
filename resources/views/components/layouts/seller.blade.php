@props(['title' => null])
{{-- Layout penjual (revisi 4 Des 2026): sederhana, tombol "Buat Jastip Baru" selalu terlihat. --}}
@php
    $needsAction = auth()->user()->sellerOrders()
        ->whereIn('status', [\App\Enums\OrderStatus::WaitingVerification, \App\Enums\OrderStatus::Paid, \App\Enums\OrderStatus::Purchased])
        ->count();

    $menu = [
        ['label' => 'Ringkasan', 'icon' => 'home', 'route' => 'seller.dashboard', 'pattern' => 'seller'],
        ['label' => 'Pesanan Masuk', 'icon' => 'receipt', 'route' => 'seller.orders.index', 'pattern' => 'seller/orders*', 'badge' => $needsAction],
        ['label' => 'Jastip Saya', 'icon' => 'calendar', 'route' => 'seller.trips.index', 'pattern' => 'seller/trips*'],
        ['label' => 'Galeri', 'icon' => 'heart', 'route' => 'seller.gallery.index', 'pattern' => 'seller/gallery*'],
        ['label' => 'Titik Ambil', 'icon' => 'map-pin', 'route' => 'seller.pickup-points.index', 'pattern' => 'seller/pickup-points*'],
        ['label' => 'Ulasan', 'icon' => 'star', 'route' => 'seller.reviews.index', 'pattern' => 'seller/reviews*'],
    ];
@endphp
<x-app-layout :title="$title">
    <div class="md:grid md:grid-cols-[14rem_1fr] md:gap-8">
        <aside class="mb-6 md:mb-0">
            <x-button :href="route('seller.trips.create')" class="w-full"><x-icon name="plus" class="size-5" /> Buat Jastip Baru</x-button>

            <nav aria-label="Menu penjual" class="mt-4 hidden md:block">
                <p class="mb-2 hidden truncate px-3 text-xs font-semibold text-ink-500 md:block">{{ auth()->user()->sellerProfile?->shop_name }}</p>
                <ul class="flex gap-2 md:flex-col md:gap-0.5">
                    @foreach ($menu as $item)
                        @php($active = request()->is($item['pattern']))
                        <li>
                            <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                                class="flex h-11 items-center gap-3 whitespace-nowrap rounded-lg px-3 text-sm font-medium transition-colors {{ $active ? 'bg-ocean-50 text-ocean-800' : 'text-ink-700 hover:bg-ink-100' }}">
                                <x-icon :name="$item['icon']" class="size-5 {{ $active ? 'text-ocean-700' : 'text-ink-500' }}" />
                                <span class="flex-1">{{ $item['label'] }}</span>
                                @if (! empty($item['badge']))
                                    <span class="rounded-full bg-sun-100 px-2 text-xs font-semibold text-sun-800">{{ $item['badge'] }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </aside>
        <div class="min-w-0 space-y-6">
            {{ $slot }}
        </div>
    </div>
</x-app-layout>
