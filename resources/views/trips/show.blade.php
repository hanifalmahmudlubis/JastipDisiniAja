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

    {{-- Hero detail (DESIGN.md revisi 6): panel mint bersudut besar + kartu rincian putih --}}
    <section class="mt-4 grid gap-6 rounded-3xl bg-sun-200 p-6 md:grid-cols-[1.3fr_1fr] md:p-10">
        <div class="flex flex-col">
            <div class="flex flex-wrap items-center gap-2">
                @if ($trip->status === \App\Enums\TripStatus::Open)
                    <x-countdown :until="$trip->close_order_at" />
                @else
                    <x-status-badge :status="$trip->status" />
                @endif
            </div>
            <p class="mt-6 text-sm font-medium text-ocean-600">{{ $origin }} ke</p>
            <p class="font-display text-5xl font-extrabold uppercase leading-[0.95] tracking-tight md:text-7xl">{{ $destination }}</p>
            <h1 class="mt-5 max-w-xl text-xl font-semibold leading-snug md:text-2xl">{{ $trip->title }}</h1>
            <div class="mt-6 flex flex-wrap items-center gap-3">
                <x-share-button :url="route('trips.show', $trip)" :title="$trip->title" />
                <x-report-button type="trip" :id="$trip->id" label="Laporkan" :subject="$trip->title" />
            </div>
        </div>

        <div class="grid content-start gap-4">
        @if ($trip->cover_path || ($heroImage = $trip->galleryImages->first()))
            <img src="{{ $trip->cover_path ? Storage::disk('public')->url($trip->cover_path) : $heroImage->url() }}" alt="{{ isset($heroImage) && $heroImage?->caption ? $heroImage->caption : 'Foto jastip' }}" class="aspect-[4/3] w-full rounded-2xl object-cover">
        @endif
        <dl class="grid content-start gap-3 rounded-2xl bg-white p-5 text-sm">
            <div class="flex justify-between gap-4"><dt class="text-ink-500">Berangkat</dt><dd class="text-right font-semibold">{{ \App\Support\Format::date($trip->depart_date) }} – {{ \App\Support\Format::date($trip->return_date) }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-ink-500">Barang tiba sekitar</dt><dd class="text-right font-semibold">{{ \App\Support\Format::date($trip->estimated_arrival_date) }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-ink-500">Cara terima</dt><dd class="text-right font-semibold">{{ $methods->map->label()->join(' atau ') }}</dd></div>
            <div class="flex justify-between gap-4 border-t border-ink-200 pt-3"><dt class="text-ink-500">Pesanan ditutup</dt><dd class="text-right font-semibold">{{ \App\Support\Format::datetime($trip->close_order_at) }}</dd></div>
        </dl>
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
