<x-app-layout title="Beranda">
    {{-- Hero: gradasi bergerak + chip kota yang meluncur (DESIGN.md revisi) --}}
    <section class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-teal-700 via-cyan-700 to-violet-700 bg-[length:200%_200%] px-6 py-10 text-white shadow-xl shadow-cyan-700/20 animate-gradient-x md:px-10 md:py-14">
        <span aria-hidden="true" class="blob -right-10 -top-16 size-64 bg-amber-300 opacity-40"></span>
        <span aria-hidden="true" class="blob -bottom-20 left-10 size-72 bg-fuchsia-400 opacity-40 [animation-delay:-6s]"></span>

        <div class="relative max-w-2xl space-y-3 stagger">
            <h1 class="text-3xl font-extrabold leading-tight tracking-tight md:text-5xl">Mau titip apa dari kota lain?</h1>
            <p class="text-base text-white/90 md:text-lg">Temukan jastiper yang sedang pergi ke kota tujuanmu, titip sebelum order ditutup, dan pantau pesanan sampai diterima.</p>
            <form action="{{ route('trips.index') }}" method="GET" class="flex max-w-lg gap-2 pt-2" role="search">
                <label for="hero-q" class="sr-only">Cari kota tujuan atau barang</label>
                <input id="hero-q" name="q" type="search" placeholder="Cari kota tujuan atau barang…"
                    class="h-12 flex-1 rounded-xl border-0 bg-white/95 px-4 text-stone-900 shadow-lg placeholder:text-stone-500 focus:ring-2 focus:ring-amber-300">
                <button class="grid h-12 w-12 place-items-center rounded-xl bg-amber-400 text-stone-900 shadow-lg transition hover:-translate-y-0.5 hover:bg-amber-300 active:scale-95">
                    <x-icon name="magnifying-glass" label="Cari" />
                </button>
            </form>
        </div>

        @php($marquee = $popularCities->isNotEmpty() ? $popularCities->pluck('name')->map(fn ($n) => \App\Support\Palette::shortCity($n))->all() : ['Bandung', 'Yogyakarta', 'Denpasar', 'Jakarta', 'Surabaya', 'Malang', 'Medan', 'Makassar'])
        <div class="relative mt-8 overflow-hidden [mask-image:linear-gradient(90deg,transparent,#000_10%,#000_90%,transparent)]" aria-hidden="true">
            <div class="flex w-max gap-3 animate-marquee hover:[animation-play-state:paused]">
                @foreach (array_merge($marquee, $marquee, $marquee) as $city)
                    <span class="rounded-full bg-white/15 px-4 py-1.5 text-sm font-semibold ring-1 ring-white/30 backdrop-blur">{{ $city }}</span>
                @endforeach
            </div>
        </div>
    </section>

    @if ($popularCities->isNotEmpty())
        <section class="mt-8 space-y-3" aria-labelledby="kota-populer">
            <h2 id="kota-populer" class="text-lg font-bold">Kota populer</h2>
            <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 stagger">
                @foreach ($popularCities as $city)
                    <a href="{{ route('trips.index', ['city' => $city->id]) }}"
                        class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold ring-1 ring-inset transition hover:-translate-y-0.5 hover:shadow-md {{ \App\Support\Palette::chip($city->name) }}">
                        {{ \App\Support\Palette::shortCity($city->name) }}
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if ($closingSoon->isEmpty() && $latest->isEmpty())
        <x-empty-state icon="map-pin" title="Belum ada trip yang buka"
            description="Trip dari jastiper akan muncul di sini begitu mereka mengumumkan perjalanan." class="mt-8" />
    @else
        <section class="mt-10 space-y-4" aria-labelledby="segera-tutup">
            <div class="flex items-end justify-between">
                <h2 id="segera-tutup" class="flex items-center gap-2 text-lg font-bold">
                    <span class="grid size-8 place-items-center rounded-lg bg-rose-600 text-white animate-pulse"><x-icon name="clock" class="size-5" /></span>
                    Segera tutup
                </h2>
                <a href="{{ route('trips.index', ['sort' => 'closing']) }}" class="text-sm font-semibold text-teal-700 hover:text-teal-800">Lihat semua</a>
            </div>
            <div class="-mx-4 flex snap-x snap-mandatory gap-4 overflow-x-auto px-4 pb-3 md:mx-0 md:grid md:grid-cols-3 md:overflow-visible md:px-0 stagger">
                @foreach ($closingSoon as $trip)
                    <x-trip-card :trip="$trip" class="w-72 shrink-0 snap-start md:w-auto" />
                @endforeach
            </div>
        </section>

        <section class="mt-10 space-y-4" aria-labelledby="trip-terbaru">
            <div class="flex items-end justify-between">
                <h2 id="trip-terbaru" class="text-lg font-bold">Trip terbaru</h2>
                <a href="{{ route('trips.index', ['sort' => 'newest']) }}" class="text-sm font-semibold text-teal-700 hover:text-teal-800">Cari & filter</a>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($latest as $i => $trip)
                    <x-trip-card :trip="$trip" class="reveal" x-data x-intersect.once="$el.classList.add('reveal-in')" style="transition-delay: {{ ($i % 3) * 80 }}ms" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- Ajakan jadi jastiper --}}
    <section class="reveal mt-12 overflow-hidden rounded-3xl bg-gradient-to-r from-violet-700 to-fuchsia-700 p-6 text-white shadow-xl shadow-violet-700/20 md:flex md:items-center md:justify-between md:p-10"
        x-data x-intersect.once="$el.classList.add('reveal-in')">
        <div class="max-w-xl space-y-2">
            <h2 class="text-2xl font-extrabold">Sering bepergian? Jadi jastiper.</h2>
            <p class="text-white/90">Umumkan perjalananmu, terima titipan, dan dapatkan fee dari setiap barang.</p>
        </div>
        <a href="{{ auth()->check() ? route('seller.apply') : route('register') }}"
            class="mt-5 inline-flex h-12 items-center rounded-xl bg-white px-6 font-bold text-violet-700 shadow-lg transition hover:-translate-y-0.5 hover:shadow-xl md:mt-0">
            Mulai jadi jastiper
        </a>
    </section>
</x-app-layout>
