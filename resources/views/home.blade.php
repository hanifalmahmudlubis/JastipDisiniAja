@php
    $featured = $closingSoon->first();
    $carousel = $closingSoon->merge($latest)->unique('id')->values();
    $benefits = [
        ['icon' => 'shield-check', 'title' => 'Jastiper diperiksa admin', 'text' => 'Identitas & rekening dicek sebelum buka jastip'],
        ['icon' => 'receipt', 'title' => 'Uang langsung ke jastiper', 'text' => 'Tanpa potongan, bukti transfer tersimpan'],
        ['icon' => 'truck', 'title' => 'Pantau sampai tiba', 'text' => 'Status pesanan jelas dari bayar sampai diterima'],
    ];
@endphp
<x-app-layout title="Beranda">
    {{-- Hero (layout referensi revisi 6): kiri judul & cari, kanan jastip unggulan + keunggulan --}}
    <section class="grid gap-8 rounded-3xl bg-sun-200 p-6 md:grid-cols-[1.25fr_1fr] md:p-10 lg:p-12">
        <div class="flex flex-col">
            <h1 class="font-display text-[2.1rem] font-extrabold uppercase leading-[0.98] tracking-tight text-ink-900 sm:text-[2.6rem] lg:text-[3.3rem]"><span class="block whitespace-nowrap">Titip oleh-oleh</span><span class="block text-ocean-600">dari kota mana saja</span></h1>
            <p class="mt-5 max-w-md text-base text-ink-700">Temukan jastiper yang sedang berangkat ke kota tujuanmu. Titip sebelum pesanan ditutup, bayar langsung ke mereka, dan pantau sampai barang tiba.</p>

            <form action="{{ route('trips.index') }}" method="GET" class="mt-7 flex h-14 max-w-md items-center rounded-full bg-white pl-5 pr-1.5" role="search">
                <label for="hero-q" class="sr-only">Cari kota tujuan atau barang</label>
                <input id="hero-q" name="q" type="search" placeholder="Cari kota atau barang, mis. bakpia"
                    class="h-full min-w-0 flex-1 border-0 bg-transparent px-0 text-sm text-ink-900 placeholder:text-ink-500 focus:ring-0">
                <button class="grid size-11 place-items-center rounded-full bg-ocean-900 text-white hover:bg-ocean-700"><x-icon name="magnifying-glass" label="Cari" class="size-5" /></button>
            </form>

            @if ($popularCities->isNotEmpty())
                <div class="mt-5">
                    <p class="text-sm font-semibold text-ink-800">Kota populer:</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($popularCities->take(5) as $city)
                            <a href="{{ route('trips.index', ['city' => $city->id]) }}" class="rounded-full bg-white px-3.5 py-1.5 text-sm font-medium text-ink-800 hover:bg-ocean-900 hover:text-white">{{ \App\Support\Palette::shortCity($city->name) }}</a>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($trust['sellers'] > 0)
                <div class="mt-8 inline-flex w-fit items-center gap-4 rounded-2xl bg-white px-4 py-3">
                    <div class="flex -space-x-2" aria-hidden="true">
                        @foreach ($trust['faces'] as $name)
                            <span class="grid size-9 place-items-center rounded-full border-2 border-white bg-gradient-to-br {{ \App\Support\Palette::gradient($name) }} text-xs font-bold text-white">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
                        @endforeach
                    </div>
                    <div class="text-sm">
                        <p class="font-bold text-ink-900">{{ $trust['sellers'] }} jastiper terverifikasi</p>
                        <p class="text-ink-600">
                            @if ($trust['rating'] > 0) <span class="text-[#E5A100]">★★★★★</span> {{ number_format($trust['rating'], 1) }} rata-rata, @endif
                            {{ number_format($trust['completed'], 0, ',', '.') }} pesanan selesai
                        </p>
                    </div>
                </div>
            @endif
        </div>

        <div class="flex flex-col gap-3">
            @if ($featured)
                <x-trip-card :trip="$featured" class="border-0" />
            @endif
            <ul class="grid gap-2">
                @foreach ($benefits as $b)
                    <li class="flex items-center gap-3 rounded-2xl bg-white/80 px-4 py-3">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-sun-200 text-ocean-700"><x-icon :name="$b['icon']" class="size-5" /></span>
                        <span class="text-sm"><span class="block font-semibold text-ink-900">{{ $b['title'] }}</span><span class="text-ink-600">{{ $b['text'] }}</span></span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    @if ($carousel->isEmpty())
        <x-empty-state icon="map-pin" title="Belum ada jastip yang buka"
            description="Jastip dari para jastiper muncul di sini begitu mereka mengumumkan perjalanan." class="mt-10" />
    @else
        {{-- Katalog geser dengan tombol ‹ › (layout referensi) --}}
        <section class="mt-14" aria-labelledby="jastip-buka" x-data>
            <div class="mb-5 flex items-end justify-between gap-4">
                <div>
                    <h2 id="jastip-buka" class="text-3xl font-extrabold uppercase md:text-4xl">Jastip yang buka</h2>
                    <p class="mt-1 text-ink-600">Yang paling cepat tutup ada di depan.</p>
                </div>
                <div class="hidden gap-2 sm:flex">
                    <button type="button" x-on:click="$refs.rail.scrollBy({ left: -320, behavior: 'smooth' })" class="grid size-11 place-items-center rounded-full border border-ink-300 hover:border-ink-900"><x-icon name="arrow-left" label="Sebelumnya" class="size-4" /></button>
                    <button type="button" x-on:click="$refs.rail.scrollBy({ left: 320, behavior: 'smooth' })" class="grid size-11 place-items-center rounded-full bg-ocean-900 text-white hover:bg-ocean-700"><x-icon name="arrow-right" label="Berikutnya" class="size-4" /></button>
                </div>
            </div>
            <div x-ref="rail" class="-mx-4 flex snap-x snap-mandatory gap-4 overflow-x-auto px-4 pb-2 [scrollbar-width:none] md:mx-0 md:px-0">
                @foreach ($carousel as $trip)
                    <x-trip-card :trip="$trip" class="w-[17rem] shrink-0 snap-start" />
                @endforeach
            </div>
            <a href="{{ route('trips.index') }}" class="mt-4 inline-flex text-sm font-semibold text-ocean-700 hover:underline">Lihat semua jastip</a>
        </section>
    @endif

    @if ($popularCities->isNotEmpty())
        <section class="mt-14" aria-labelledby="kota-tujuan">
            <h2 id="kota-tujuan" class="text-3xl font-extrabold uppercase md:text-4xl">Kota tujuan</h2>
            <p class="mt-1 text-ink-600">Lihat jastip berdasarkan kota yang ingin kamu titipi.</p>
            <div class="mt-5 grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach ($popularCities->take(4) as $city)
                    <a href="{{ route('trips.index', ['city' => $city->id]) }}" class="group flex flex-col rounded-2xl border border-ink-200 bg-white p-3 hover:border-ink-400">
                        <div class="relative rounded-xl bg-sun-200 px-4 pt-4">
                            <x-city-art :city="$city->name" class="mx-auto h-32 w-full" />
                            <span class="absolute -bottom-5 left-4 grid size-10 place-items-center rounded-full border border-ink-200 bg-white"><x-icon name="map-pin" class="size-5" /></span>
                        </div>
                        <div class="px-1 pb-1 pt-7">
                            <p class="font-display text-lg font-extrabold uppercase leading-none">{{ \App\Support\Palette::shortCity($city->name) }}</p>
                            <p class="mt-1 text-sm text-ink-500">{{ $city->open_trips }} jastip sedang buka</p>
                            <span class="mt-3 inline-flex items-center gap-1 text-sm font-semibold group-hover:underline">Lihat <x-icon name="arrow-right" class="size-4" /></span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if (! auth()->check() || auth()->user()->isBuyer())
        <section class="mt-14 flex flex-col gap-4 rounded-3xl bg-ink-100 p-5 sm:flex-row sm:items-center md:px-8">
            <span class="grid size-12 shrink-0 place-items-center rounded-full bg-white text-ocean-700"><x-icon name="building-storefront" class="size-6" /></span>
            <div class="flex-1">
                <p class="font-bold text-ink-900">Mau berangkat ke luar kota?</p>
                <p class="text-sm text-ink-600">Buka jastip untuk perjalananmu. Pengajuan diperiksa admin dulu supaya pembeli percaya.</p>
            </div>
            <x-button :href="auth()->check() ? route('seller.apply') : route('register', ['as' => 'seller'])">Ajukan jadi jastiper</x-button>
        </section>
    @endif
</x-app-layout>
