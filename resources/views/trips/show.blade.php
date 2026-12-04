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

    {{-- Hero = boarding pass besar (identitas utama, DESIGN.md revisi 4 Des 2026) --}}
    <section class="mt-3 overflow-hidden rounded-[20px] border-2 border-ink-900 bg-white md:grid md:grid-cols-[1fr_15rem]">
        <div class="p-6 md:p-8">
            <div class="flex flex-wrap items-center gap-2">
                <x-status-badge :status="$trip->status" />
                @if ($trip->status === \App\Enums\TripStatus::Open)
                    <x-countdown :until="$trip->close_order_at" />
                @endif
            </div>
            <div class="mt-5 grid grid-cols-[auto_1fr_auto] items-end gap-4">
                <div>
                    <p class="font-display text-5xl font-extrabold leading-none tracking-tight md:text-7xl">{{ \App\Support\Palette::code($trip->originCity->name) }}</p>
                    <p class="mt-2 text-sm text-ink-600">{{ $origin }}</p>
                </div>
                <div class="mb-8 flex items-center gap-2 text-ocean-600" aria-hidden="true">
                    <span class="h-0 flex-1 border-t-2 border-dotted border-ink-300"></span>
                    <svg viewBox="0 0 24 24" class="size-7" fill="currentColor"><path d="M21.5 15.5v-2l-8-5V3a1.5 1.5 0 0 0-3 0v5.5l-8 5v2l8-2.5V18l-2 1.5V21l3.5-1 3.5 1v-1.5l-2-1.5v-5z" transform="rotate(90 12 12)"/></svg>
                    <span class="h-0 flex-1 border-t-2 border-dotted border-ink-300"></span>
                </div>
                <div class="text-right">
                    <p class="font-display text-5xl font-extrabold leading-none tracking-tight text-ocean-600 md:text-7xl">{{ \App\Support\Palette::code($trip->destinationCity->name) }}</p>
                    <p class="mt-2 text-sm text-ink-600">{{ $destination }}</p>
                </div>
            </div>
            <h1 class="mt-6 max-w-2xl text-xl font-bold leading-snug md:text-2xl">{{ $trip->title }}</h1>
        </div>

        {{-- Sobekan tiket: rincian perjalanan --}}
        <dl class="grid grid-cols-2 gap-4 border-t-2 border-dashed border-ink-300 bg-sun-100 p-6 text-sm md:grid-cols-1 md:border-l-2 md:border-t-0 md:p-8">
            <div><dt class="text-ink-600">Berangkat</dt><dd class="font-semibold">{{ \App\Support\Format::date($trip->depart_date) }} – {{ \App\Support\Format::date($trip->return_date) }}</dd></div>
            <div><dt class="text-ink-600">Barang tiba sekitar</dt><dd class="font-semibold">{{ \App\Support\Format::date($trip->estimated_arrival_date) }}</dd></div>
            <div><dt class="text-ink-600">Cara terima</dt><dd class="font-semibold">{{ $methods->map->label()->join(' atau ') }}</dd></div>
            <div><x-share-button :url="route('trips.show', $trip)" :title="$trip->title" /></div>
        </dl>
    </section>

    <div class="mt-2 flex justify-end">
        <x-report-button type="trip" :id="$trip->id" label="Laporkan trip" :subject="$trip->title" />
    </div>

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
                    <div class="rounded-xl bg-bloom-50 p-2"><dt class="text-ink-600">Balas chat</dt><dd class="text-lg font-bold text-bloom-700">{{ $profile?->avg_response_minutes ? '±'.$profile->avg_response_minutes.'m' : '—' }}</dd></div>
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
