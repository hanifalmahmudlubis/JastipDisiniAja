@php
    $origin = \App\Support\Palette::shortCity($trip->originCity->name);
    $destination = \App\Support\Palette::shortCity($trip->destinationCity->name);
    $profile = $trip->seller->sellerProfile;
    $methods = collect($trip->shipping_methods)->map(fn ($m) => \App\Enums\ShippingMethod::tryFrom($m))->filter();
@endphp
<x-app-layout :title="$trip->title">
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('trips.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-ocean-700">
        <x-icon name="arrow-left" class="size-4" /> Kembali
    </a>

    {{-- Hero gaya halaman produk butik (DESIGN.md revisi 5) --}}
    <section class="mt-4 grid gap-8 md:grid-cols-[1.1fr_1fr]">
        <div class="relative flex aspect-[4/3] flex-col justify-between bg-sun-200 p-6 md:p-10">
            @if ($trip->cover_path)
                <img src="{{ Storage::disk('public')->url($trip->cover_path) }}" alt="Sampul {{ $trip->title }}" class="absolute inset-0 size-full object-cover">
            @endif
            <div class="relative">
                @if ($trip->status === \App\Enums\TripStatus::Open)
                    <x-countdown :until="$trip->close_order_at" />
                @else
                    <x-status-badge :status="$trip->status" />
                @endif
            </div>
            <div class="relative {{ $trip->cover_path ? 'text-white' : 'text-ink-900' }}">
                <p class="text-base">dari {{ $origin }}</p>
                <p class="font-display text-5xl italic leading-none md:text-7xl">{{ $destination }}</p>
            </div>
        </div>

        <div class="flex flex-col">
            <h1 class="text-3xl leading-tight md:text-4xl">{{ $trip->title }}</h1>
            <dl class="mt-6 divide-y divide-ink-300 border-y border-ink-300 text-sm">
                <div class="flex justify-between gap-4 py-3"><dt class="text-ink-500">Berangkat</dt><dd class="text-right">{{ \App\Support\Format::date($trip->depart_date) }} – {{ \App\Support\Format::date($trip->return_date) }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-ink-500">Barang tiba sekitar</dt><dd class="text-right">{{ \App\Support\Format::date($trip->estimated_arrival_date) }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-ink-500">Cara terima</dt><dd class="text-right">{{ $methods->map->label()->join(' atau ') }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-ink-500">Pesanan ditutup</dt><dd class="text-right">{{ \App\Support\Format::datetime($trip->close_order_at) }}</dd></div>
            </dl>
            <div class="mt-6 flex flex-wrap items-center gap-3">
                <x-share-button :url="route('trips.show', $trip)" :title="$trip->title" />
                <x-report-button type="trip" :id="$trip->id" label="Laporkan" :subject="$trip->title" />
            </div>
        </div>
    </section>


    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_20rem]">
        <div class="space-y-6">
            {{-- Produk --}}
            <section aria-labelledby="produk" class="space-y-3">
                <h2 id="produk" class="text-lg font-bold">Produk ({{ $products->count() }})</h2>
                @if ($products->isEmpty())
                    <x-empty-state icon="shopping-bag" title="Belum ada produk" description="Penjual belum menambahkan barang di trip ini." />
                @else
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 ">
                        @foreach ($products as $product)
                            <x-product-card :product="$product->setRelation('trip', $trip)">
                                @if ($trip->isOpenForOrders() && (! auth()->check() || auth()->user()->isBuyer()))
                                    <livewire:add-to-cart :product="$product" :key="'add-'.$product->id" />
                                @endif
                            </x-product-card>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Aturan --}}
            <section x-data="{ open: false }" class="rounded-xl bg-white border border-ink-200">
                <button type="button" x-on:click="open = !open" :aria-expanded="open"
                    class="flex w-full items-center justify-between p-4 text-left font-semibold">
                    Kebijakan fee & aturan
                    <x-icon name="chevron-down" class="size-5 transition-transform duration-300" ::class="open && 'rotate-180'" />
                </button>
                <div x-show="open" x-collapse class="space-y-3 px-4 pb-4 text-sm text-ink-700">
                    <p><span class="font-semibold text-ink-900">Fee:</span> {{ $trip->fee_policy }}</p>
                    <p class="whitespace-pre-line">{{ $trip->description }}</p>
                    @if ($trip->pickupPoints->isNotEmpty())
                        <div>
                            <p class="font-semibold text-ink-900">Titik ambil</p>
                            <ul class="mt-1 space-y-1">
                                @foreach ($trip->pickupPoints as $point)
                                    <li class="flex gap-2"><x-icon name="map-pin" class="size-4 shrink-0 text-bloom-600" /> {{ $point->name }}, {{ $point->city->name }}{{ $point->opening_hours ? " ({$point->opening_hours})" : '' }} <x-map-link :point="$point" class="text-ocean-700" /></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        {{-- Penjual: kepercayaan di depan (DESIGN.md §1) --}}
        <aside class="space-y-3 lg:sticky lg:top-20 lg:self-start">
            <div class="rounded-xl bg-white p-4 border border-ink-200 ">
                <x-seller-badge :seller="$trip->seller" size="lg" />
                @if ($profile?->bio)
                    <p class="mt-3 line-clamp-3 text-sm text-ink-600">{{ $profile->bio }}</p>
                @endif
                <dl class="mt-3 grid grid-cols-2 gap-2 text-center text-xs">
                    <div class="rounded-xl bg-ocean-50 p-2"><dt class="text-ink-600">Trip selesai</dt><dd class="text-lg font-bold text-ocean-700">{{ $profile?->completed_trips_count ?? 0 }}</dd></div>
                    <div class="rounded-xl bg-sun-200 p-2"><dt class="text-ink-600">Balas chat</dt><dd class="text-lg font-bold text-ink-900">{{ $profile?->avg_response_minutes ? '±'.$profile->avg_response_minutes.'m' : '—' }}</dd></div>
                </dl>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <x-button :href="route('sellers.show', $trip->seller)" variant="secondary" size="sm">Profil</x-button>
                    @auth
                        @if (auth()->user()->isBuyer())
                            <form method="POST" action="{{ route('chat.start') }}">
                                @csrf
                                <input type="hidden" name="seller_id" value="{{ $trip->seller_id }}">
                                <input type="hidden" name="trip_id" value="{{ $trip->id }}">
                                <x-button size="sm" class="w-full"><x-icon name="chat" class="size-4" /> Chat</x-button>
                            </form>
                        @endif
                    @else
                        <x-button :href="route('login')" size="sm"><x-icon name="chat" class="size-4" /> Chat</x-button>
                    @endauth
                </div>
            </div>
        </aside>
    </div>
</x-app-layout>
