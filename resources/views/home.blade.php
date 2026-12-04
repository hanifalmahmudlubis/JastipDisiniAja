<x-app-layout title="Beranda">
    {{-- Hero: blok kuning + tiket jastip nyata yang paling cepat tutup (DESIGN.md revisi 4 Des 2026) --}}
    <section class="grid items-center gap-8 rounded-[20px] bg-sun-400 px-6 py-10 md:grid-cols-[1.2fr_1fr] md:px-10 md:py-14">
        <div class="max-w-xl">
            <h1 class="font-display text-4xl font-extrabold leading-[1.05] tracking-tight text-ink-900 md:text-[3.4rem]">Titip barang dari kota yang belum sempat kamu datangi.</h1>
            <p class="mt-4 text-base text-ink-800 md:text-lg">Cari jastiper yang sedang berangkat ke sana, titip sebelum pesanan ditutup, lalu pantau sampai barang di tanganmu.</p>
            <form action="{{ route('trips.index') }}" method="GET" class="mt-6 flex max-w-md gap-2" role="search">
                <label for="hero-q" class="sr-only">Cari kota tujuan atau barang</label>
                <input id="hero-q" name="q" type="search" placeholder="Bandung, bakpia, sepatu…"
                    class="h-12 flex-1 rounded-lg border-2 border-ink-900 bg-white px-4 text-ink-900 placeholder:text-ink-500 focus:border-ocean-600 focus:ring-0">
                <button class="h-12 rounded-lg bg-ink-900 px-5 font-semibold text-white hover:bg-ocean-700">Cari</button>
            </form>
        </div>

        @if ($featured = $closingSoon->first())
            <div class="hidden md:block">
                <p class="mb-2 text-sm font-semibold text-ink-800">Paling cepat tutup</p>
                <x-trip-card :trip="$featured" class="border-ink-900" />
            </div>
        @endif
    </section>

    @if ($popularCities->isNotEmpty())
        <nav class="mt-6 flex flex-wrap items-center gap-2" aria-label="Kota tujuan populer">
            <span class="mr-1 text-sm text-ink-600">Sering dituju:</span>
            @foreach ($popularCities as $city)
                <a href="{{ route('trips.index', ['city' => $city->id]) }}"
                    class="inline-flex items-center gap-1.5 rounded-md border border-ink-200 bg-white px-2.5 py-1 text-sm hover:border-ocean-600">
                    <span class="font-display font-bold text-ocean-600">{{ \App\Support\Palette::code($city->name) }}</span>
                    {{ \App\Support\Palette::shortCity($city->name) }}
                </a>
            @endforeach
        </nav>
    @endif

    @if ($closingSoon->isEmpty() && $latest->isEmpty())
        <x-empty-state icon="map-pin" title="Belum ada jastip yang buka"
            description="Jastip dari para jastiper muncul di sini begitu mereka mengumumkan perjalanan." class="mt-10" />
    @else
        <section class="mt-12" aria-labelledby="segera-tutup">
            <div class="mb-4 flex items-baseline justify-between gap-4">
                <h2 id="segera-tutup" class="font-display text-2xl font-bold tracking-tight">Segera tutup</h2>
                <a href="{{ route('trips.index', ['sort' => 'closing']) }}" class="text-sm font-semibold text-ocean-700 hover:underline">Lihat semua</a>
            </div>
            <div class="-mx-4 flex snap-x snap-mandatory gap-4 overflow-x-auto px-4 pb-2 md:mx-0 md:grid md:grid-cols-3 md:overflow-visible md:px-0">
                @foreach ($closingSoon as $trip)
                    <x-trip-card :trip="$trip" class="w-80 shrink-0 snap-start md:w-auto" />
                @endforeach
            </div>
        </section>

        <section class="mt-12" aria-labelledby="trip-terbaru">
            <div class="mb-4 flex items-baseline justify-between gap-4">
                <h2 id="trip-terbaru" class="font-display text-2xl font-bold tracking-tight">Baru dibuka</h2>
                <a href="{{ route('trips.index', ['sort' => 'newest']) }}" class="text-sm font-semibold text-ocean-700 hover:underline">Cari dan saring</a>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($latest as $trip)
                    <x-trip-card :trip="$trip" />
                @endforeach
            </div>
        </section>
    @endif

    @if (! auth()->check() || auth()->user()->isBuyer())
        <section class="mt-14 flex flex-col gap-4 rounded-[20px] border-2 border-dashed border-ocean-600 p-6 md:flex-row md:items-center md:justify-between md:p-8">
            <div class="max-w-xl">
                <h2 class="font-display text-2xl font-bold tracking-tight">Mau berangkat ke luar kota?</h2>
                <p class="mt-1 text-ink-700">Buka jastip untuk perjalananmu. Admin memeriksa setiap jastiper dulu, jadi pembeli berani menitip.</p>
            </div>
            <x-button :href="auth()->check() ? route('seller.apply') : route('register', ['as' => 'seller'])" class="shrink-0">Ajukan jadi jastiper</x-button>
        </section>
    @endif
</x-app-layout>
