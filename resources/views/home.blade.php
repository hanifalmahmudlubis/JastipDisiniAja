<x-app-layout title="Beranda">
    {{-- Hero petrol penuh, gaya katalog butik (DESIGN.md revisi 5) --}}
    <section class="-mx-4 -mt-6 flex min-h-[26rem] flex-col justify-end bg-ocean-600 px-6 pb-10 pt-16 text-ink-50 md:mx-0 md:min-h-[30rem] md:px-12 md:pb-14">
        <h1 class="max-w-3xl font-display text-[2.6rem] font-normal leading-[1.08] md:text-[4.2rem]">Oleh-oleh dari kota lain, dibawakan oleh yang sedang ke sana.</h1>
        <p class="mt-5 max-w-xl text-base text-ink-50/85 md:text-lg">Titip ke jastiper yang sudah diperiksa admin. Bayar langsung ke mereka, pantau sampai barang di tanganmu.</p>
        <div class="mt-8 flex flex-wrap items-center gap-3">
            <a href="{{ route('trips.index') }}" class="inline-flex h-11 items-center border border-ink-50 px-7 text-xs uppercase tracking-[0.16em] transition-colors hover:bg-ink-50 hover:text-ocean-700">Lihat semua jastip</a>
            <form action="{{ route('trips.index') }}" method="GET" class="flex h-11 min-w-0 flex-1 basis-64 items-center border-b border-ink-50/60 sm:max-w-xs" role="search">
                <label for="hero-q" class="sr-only">Cari kota tujuan atau barang</label>
                <input id="hero-q" name="q" type="search" placeholder="Cari kota atau barang"
                    class="h-full min-w-0 flex-1 border-0 bg-transparent px-0 text-ink-50 placeholder:text-ink-50/60 focus:ring-0">
                <button class="text-ink-50"><x-icon name="magnifying-glass" label="Cari" class="size-5" /></button>
            </form>
        </div>
    </section>

    @if ($popularCities->isNotEmpty())
        <nav class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-2 border-b border-ink-300 pb-4" aria-label="Kota tujuan populer">
            @foreach ($popularCities as $city)
                <a href="{{ route('trips.index', ['city' => $city->id]) }}" class="text-[0.72rem] uppercase tracking-[0.14em] text-ink-600 hover:text-ink-900">{{ \App\Support\Palette::shortCity($city->name) }}</a>
            @endforeach
        </nav>
    @endif

    @if ($closingSoon->isEmpty() && $latest->isEmpty())
        <x-empty-state icon="map-pin" title="Belum ada jastip yang buka"
            description="Jastip dari para jastiper muncul di sini begitu mereka mengumumkan perjalanan." class="mt-10" />
    @else
        <section class="mt-12" aria-labelledby="segera-tutup">
            <div class="mb-6 flex items-baseline justify-between gap-4">
                <h2 id="segera-tutup" class="text-3xl">Segera tutup</h2>
                <a href="{{ route('trips.index', ['sort' => 'closing']) }}" class="text-[0.72rem] uppercase tracking-[0.14em] text-ink-700 underline-offset-4 hover:underline">Lihat semua</a>
            </div>
            <div class="-mx-4 flex snap-x snap-mandatory gap-5 overflow-x-auto px-4 pb-2 md:mx-0 md:grid md:grid-cols-3 md:overflow-visible md:px-0">
                @foreach ($closingSoon as $trip)
                    <x-trip-card :trip="$trip" class="w-72 shrink-0 snap-start md:w-auto" />
                @endforeach
            </div>
        </section>

        <section class="mt-16" aria-labelledby="trip-terbaru">
            <div class="mb-6 flex items-baseline justify-between gap-4">
                <h2 id="trip-terbaru" class="text-3xl">Baru dibuka</h2>
                <a href="{{ route('trips.index', ['sort' => 'newest']) }}" class="text-[0.72rem] uppercase tracking-[0.14em] text-ink-700 underline-offset-4 hover:underline">Cari dan saring</a>
            </div>
            <div class="grid gap-x-5 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($latest as $trip)
                    <x-trip-card :trip="$trip" />
                @endforeach
            </div>
        </section>
    @endif

    @if (! auth()->check() || auth()->user()->isBuyer())
        <section class="mt-20 grid gap-6 bg-sun-200 px-6 py-10 md:grid-cols-[1fr_auto] md:items-end md:px-12 md:py-14">
            <div class="max-w-xl">
                <h2 class="text-3xl md:text-4xl">Sedang merencanakan perjalanan?</h2>
                <p class="mt-3 text-ink-700">Buka jastip untuk perjalananmu. Setiap jastiper diperiksa admin lebih dulu, jadi pembeli berani menitip.</p>
            </div>
            <x-button :href="auth()->check() ? route('seller.apply') : route('register', ['as' => 'seller'])">Ajukan jadi jastiper</x-button>
        </section>
    @endif
</x-app-layout>
