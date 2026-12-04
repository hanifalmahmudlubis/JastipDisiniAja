@php
    $origin = \App\Support\Palette::shortCity($trip->originCity->name);
    $destination = \App\Support\Palette::shortCity($trip->destinationCity->name);
    $profile = $trip->seller->sellerProfile;
    $methods = collect($trip->shipping_methods)->map(fn ($m) => \App\Enums\ShippingMethod::tryFrom($m))->filter();
@endphp
<x-app-layout :title="$trip->title">
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('trips.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-teal-700">
        <x-icon name="arrow-left" class="size-4" /> Kembali
    </a>

    {{-- Hero trip (DESIGN.md §5.2) --}}
    <section class="relative mt-3 overflow-hidden rounded-3xl bg-gradient-to-br {{ \App\Support\Palette::gradient($destination) }} p-6 text-white shadow-xl md:p-8">
        @if ($trip->cover_path)
            <img src="{{ Storage::disk('public')->url($trip->cover_path) }}" alt="Sampul {{ $trip->title }}" class="absolute inset-0 size-full object-cover opacity-30 mix-blend-overlay">
        @endif
        <span aria-hidden="true" class="blob -right-16 -top-16 size-72 bg-white/30"></span>
        <div class="relative space-y-4 stagger">
            <div class="flex flex-wrap items-center gap-2">
                @auth
                    @php($bookmarked = auth()->user()->bookmarkedTrips()->whereKey($trip->id)->exists())
                    <form method="POST" action="{{ route($bookmarked ? 'trips.unbookmark' : 'trips.bookmark', $trip) }}" class="order-last ml-auto">
                        @csrf @if ($bookmarked) @method('DELETE') @endif
                        <button class="grid size-11 place-items-center rounded-full bg-white/20 ring-1 ring-white/40 backdrop-blur transition hover:scale-110 active:scale-90">
                            <x-icon name="heart" class="size-6 {{ $bookmarked ? 'fill-rose-500 text-rose-200' : '' }}" :label="$bookmarked ? 'Hapus dari simpanan' : 'Simpan trip'" />
                        </button>
                    </form>
                @endauth
                <x-status-badge :status="$trip->status" class="bg-white/90" />
                @if ($trip->status === \App\Enums\TripStatus::Open)
                    <x-countdown :until="$trip->close_order_at" />
                @endif
            </div>
            <p class="flex flex-wrap items-center gap-3 text-3xl font-extrabold tracking-tight md:text-5xl">
                <span>{{ $origin }}</span>
                <svg viewBox="0 0 24 24" class="size-8 animate-pulse" fill="currentColor" aria-hidden="true"><path d="M21.5 15.5v-2l-8-5V3a1.5 1.5 0 0 0-3 0v5.5l-8 5v2l8-2.5V18l-2 1.5V21l3.5-1 3.5 1v-1.5l-2-1.5v-5z"/></svg>
                <span>{{ $destination }}</span>
            </p>
            <h1 class="max-w-2xl text-lg font-semibold text-white/95 md:text-xl">{{ $trip->title }}</h1>
            <div class="flex flex-wrap gap-2 text-sm font-semibold">
                <span class="inline-flex items-center gap-1 rounded-full bg-white/15 px-3 py-1 ring-1 ring-white/30 backdrop-blur"><x-icon name="calendar" class="size-4" /> {{ \App\Support\Format::date($trip->depart_date) }} – {{ \App\Support\Format::date($trip->return_date) }}</span>
                <span class="inline-flex items-center gap-1 rounded-full bg-white/15 px-3 py-1 ring-1 ring-white/30 backdrop-blur"><x-icon name="truck" class="size-4" /> Tiba ±{{ \App\Support\Format::date($trip->estimated_arrival_date) }}</span>
                @foreach ($methods as $method)
                    <span class="inline-flex items-center gap-1 rounded-full bg-white/15 px-3 py-1 ring-1 ring-white/30 backdrop-blur">{{ $method->label() }}</span>
                @endforeach
                <x-share-button :url="route('trips.show', $trip)" :title="$trip->title" />
            </div>
        </div>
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
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 stagger">
                        @foreach ($products as $product)
                            <x-product-card :product="$product->setRelation('trip', $trip)">
                                @if ($trip->isOpenForOrders() && auth()->id() !== $trip->seller_id)
                                    <livewire:add-to-cart :product="$product" :key="'add-'.$product->id" />
                                @endif
                            </x-product-card>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Request barang custom (desain §6) --}}
            @auth
                @if ($trip->isOpenForOrders() && auth()->id() !== $trip->seller_id)
                    <section x-data="{ open: {{ $errors->hasAny(['name', 'qty', 'reference_url']) ? 'true' : 'false' }} }" class="overflow-hidden rounded-2xl bg-gradient-to-r from-amber-50 to-rose-50 ring-1 ring-amber-700/20">
                        <button type="button" x-on:click="open = !open" :aria-expanded="open" class="flex w-full items-center justify-between gap-3 p-4 text-left">
                            <span>
                                <span class="block font-semibold">Barang yang kamu cari tidak ada?</span>
                                <span class="block text-sm text-stone-600">Minta ke jastiper — kalau disanggupi, harganya dikirim dan barang langsung masuk keranjangmu.</span>
                            </span>
                            <x-icon name="plus" class="size-6 shrink-0 text-amber-700 transition-transform duration-300" ::class="open && 'rotate-45'" />
                        </button>
                        <form method="POST" action="{{ route('custom-requests.store', $trip) }}" x-show="open" x-collapse class="space-y-3 px-4 pb-4">
                            @csrf
                            <x-input name="name" label="Nama barang" placeholder="mis. Bolu susu rasa pandan" required />
                            <div class="grid gap-3 sm:grid-cols-[1fr_8rem]">
                                <x-input name="reference_url" type="url" label="Link referensi (opsional)" placeholder="https://" />
                                <x-input name="qty" type="number" min="1" max="20" label="Jumlah" value="1" required />
                            </div>
                            <x-textarea name="description" label="Keterangan (opsional)" rows="2" placeholder="Varian, ukuran, toko tertentu…" />
                            <x-button variant="accent">Kirim permintaan</x-button>
                        </form>
                    </section>
                @endif
            @endauth

            {{-- Aturan --}}
            <section x-data="{ open: false }" class="rounded-2xl bg-white shadow-sm ring-1 ring-stone-200">
                <button type="button" x-on:click="open = !open" :aria-expanded="open"
                    class="flex w-full items-center justify-between p-4 text-left font-semibold">
                    Kebijakan fee & aturan
                    <x-icon name="chevron-down" class="size-5 transition-transform duration-300" ::class="open && 'rotate-180'" />
                </button>
                <div x-show="open" x-collapse class="space-y-3 px-4 pb-4 text-sm text-stone-700">
                    <p><span class="font-semibold text-stone-900">Fee:</span> {{ $trip->fee_policy }}</p>
                    <p class="whitespace-pre-line">{{ $trip->description }}</p>
                    @if ($trip->pickupPoints->isNotEmpty())
                        <div>
                            <p class="font-semibold text-stone-900">Titik ambil</p>
                            <ul class="mt-1 space-y-1">
                                @foreach ($trip->pickupPoints as $point)
                                    <li class="flex gap-2"><x-icon name="map-pin" class="size-4 shrink-0 text-rose-600" /> {{ $point->name }}, {{ $point->city->name }}{{ $point->opening_hours ? " ({$point->opening_hours})" : '' }} <x-map-link :point="$point" class="text-teal-700" /></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        {{-- Penjual: kepercayaan di depan (DESIGN.md §1) --}}
        <aside class="space-y-3 lg:sticky lg:top-20 lg:self-start">
            <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 animate-slide-in-right">
                <x-seller-badge :seller="$trip->seller" size="lg" />
                @if ($profile?->bio)
                    <p class="mt-3 line-clamp-3 text-sm text-stone-600">{{ $profile->bio }}</p>
                @endif
                <dl class="mt-3 grid grid-cols-2 gap-2 text-center text-xs">
                    <div class="rounded-xl bg-teal-50 p-2"><dt class="text-stone-600">Trip selesai</dt><dd class="text-lg font-bold text-teal-700">{{ $profile?->completed_trips_count ?? 0 }}</dd></div>
                    <div class="rounded-xl bg-violet-50 p-2"><dt class="text-stone-600">Balas chat</dt><dd class="text-lg font-bold text-violet-700">{{ $profile?->avg_response_minutes ? '±'.$profile->avg_response_minutes.'m' : '—' }}</dd></div>
                </dl>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <x-button :href="route('sellers.show', $trip->seller)" variant="secondary" size="sm">Profil</x-button>
                    @auth
                        @if (auth()->id() !== $trip->seller_id)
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
