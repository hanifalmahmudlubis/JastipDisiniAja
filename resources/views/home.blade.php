@php
    $role = auth()->user()?->isAdmin() ? 'admin' : (auth()->user()?->isSeller() ? 'seller' : (auth()->check() ? 'buyer' : 'guest'));

    // Slide hero dari jastip yang paling cepat tutup; bila belum ada jastip, satu slide umum.
    $slides = $closingSoon->take(3)->map(fn ($t) => [
        'line1' => 'JASTIP KE',
        'line2' => mb_strtoupper(\App\Support\Palette::shortCity($t->destinationCity?->name)),
        'meta' => \App\Support\Format::date($t->depart_date).' – '.\App\Support\Format::date($t->return_date).' · dari '.\App\Support\Palette::shortCity($t->originCity?->name).' · '.($t->seller?->sellerProfile?->shop_name ?? $t->seller?->name),
        'href' => route('trips.show', $t),
        'cta' => 'Titip sekarang',
        'city' => $t->destinationCity?->name,
    ])->values();
    if ($slides->isEmpty()) {
        $slides = collect([[
            'line1' => 'TITIP OLEH-OLEH', 'line2' => 'DARI KOTA LAIN',
            'meta' => 'Jastiper diperiksa admin · uang langsung ke jastiper',
            'href' => route('trips.index'), 'cta' => 'Lihat semua jastip', 'city' => null,
        ]]);
    }

    $gridClass = fn (int $n) => match (true) {
        $n <= 1 => 'mx-auto max-w-sm grid-cols-1',
        $n === 2 => 'mx-auto max-w-2xl grid-cols-1 sm:grid-cols-2',
        $n === 3 => 'mx-auto max-w-4xl grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
        default => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
    };
    $carousel = $closingSoon->merge($latest)->unique('id')->values()->take(8);
    $words = $popularCities->isNotEmpty()
        ? $popularCities->map(fn ($c) => \App\Support\Palette::shortCity($c->name))->all()
        : ['Bandung', 'Yogyakarta', 'Denpasar', 'Jakarta', 'Medan', 'Surabaya'];
@endphp
<x-app-layout title="Beranda">
    <h1 class="sr-only">JastipKu — titip oleh-oleh dari kota mana saja</h1>

    {{-- Hero carousel: teks naik bergiliran saat slide berganti, gambar kota zoom halus --}}
    <section aria-label="Jastip pilihan" class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-ink-100 via-sun-100 to-ink-200"
        x-data="{ i: 0, n: {{ $slides->count() }}, timer: null,
            go(k) { this.i = (k + this.n) % this.n; this.restart(); },
            restart() { clearInterval(this.timer); if (this.n > 1 && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches) { this.timer = setInterval(() => this.i = (this.i + 1) % this.n, 6500); } } }"
        x-init="restart()" x-on:mouseenter="clearInterval(timer)" x-on:mouseleave="restart()">
        @foreach ($slides as $idx => $slide)
            <div x-show="i === {{ $idx }}" @if ($idx > 0) x-cloak @endif x-transition.opacity.duration.500ms class="grid min-h-[31rem] items-center gap-4 md:grid-cols-[1fr_1.05fr]" aria-roledescription="slide" aria-label="{{ $idx + 1 }} dari {{ $slides->count() }}">
                <div class="px-7 pb-2 pt-12 md:px-14 md:py-16">
                    <p class="animate-rise font-display text-3xl font-light tracking-[0.22em] text-ink-800 md:text-5xl">{{ $slide['line1'] }}</p>
                    <p class="animate-rise font-display text-5xl font-medium tracking-[0.14em] text-ink-900 [animation-delay:140ms] md:text-7xl">{{ $slide['line2'] }}</p>
                    <span class="mt-6 block h-0.5 w-20 animate-rise bg-gold-500 [animation-delay:280ms]" aria-hidden="true"></span>
                    <p class="mt-5 max-w-md animate-rise text-sm text-ink-700 [animation-delay:380ms] md:text-base">{{ $slide['meta'] }}</p>
                    <a href="{{ $slide['href'] }}" class="group mt-8 inline-flex h-12 animate-rise items-center gap-3 bg-ocean-900 px-7 text-sm font-semibold text-white transition-colors [animation-delay:480ms] hover:bg-ocean-700">
                        {{ $slide['cta'] }}
                        <x-icon name="arrow-right" class="size-4 transition-transform duration-300 group-hover:translate-x-1" />
                    </a>
                </div>
                <div class="relative mx-5 mb-12 h-64 overflow-hidden rounded-2xl bg-white/60 md:m-6 md:h-[26rem]">
                    <x-city-art :city="$slide['city']" class="size-full animate-zoom" />
                </div>
            </div>
        @endforeach

        @if ($slides->count() > 1)
            <div class="absolute inset-x-0 bottom-5 flex items-center justify-center gap-2" role="tablist" aria-label="Pilih slide">
                @foreach ($slides as $idx => $slide)
                    <button type="button" role="tab" x-on:click="go({{ $idx }})" :aria-selected="i === {{ $idx }}" aria-label="Slide {{ $idx + 1 }}"
                        class="h-2 rounded-full transition-all duration-300" :class="i === {{ $idx }} ? 'w-7 bg-gold-500' : 'w-2 bg-ink-400 hover:bg-ink-500'"></button>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Pencarian mengambang di tepi bawah hero --}}
    <div class="relative z-10 mx-auto -mt-7 max-w-2xl px-2">
        <form action="{{ route('trips.index') }}" method="GET" role="search" class="flex h-14 items-center rounded-full border border-ink-200 bg-white pl-6 pr-1.5 shadow-[0_10px_30px_rgba(6,20,27,0.08)]">
            <label for="hero-q" class="sr-only">Cari kota tujuan atau barang</label>
            <input id="hero-q" name="q" type="search" placeholder="Cari kota tujuan atau barang, mis. bakpia"
                class="h-full min-w-0 flex-1 border-0 bg-transparent px-0 text-sm placeholder:text-ink-500 focus:ring-0">
            <button class="grid size-11 place-items-center rounded-full bg-gold-500 text-ink-900 transition-colors hover:bg-gold-400"><x-icon name="magnifying-glass" label="Cari" class="size-5" /></button>
        </form>
    </div>

    {{-- Pita nama kota yang bergerak (berhenti saat disorot) --}}
    <div class="mt-12 overflow-hidden border-y border-ink-200 py-5" aria-hidden="true">
        <div class="flex w-max animate-marquee hover:[animation-play-state:paused]">
            @foreach ([1, 2] as $copy)
                <div class="flex shrink-0 items-center">
                    @foreach (array_merge($words, $words, $words) as $word)
                        <span class="flex items-center gap-10 px-5">
                            <span class="font-display text-4xl font-extrabold uppercase text-transparent transition-colors duration-300 [-webkit-text-stroke:1.5px_#CCD0CF] hover:text-ink-900 hover:[-webkit-text-stroke-color:#06141B] md:text-6xl">{{ $word }}</span>
                            <span class="text-2xl text-gold-500">✦</span>
                        </span>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>

    @if ($carousel->isEmpty())
        <x-empty-state icon="map-pin" title="Belum ada jastip yang buka"
            description="Jastip dari para jastiper muncul di sini begitu mereka mengumumkan perjalanan." class="mt-14" />
    @else
        <section class="mt-16" aria-labelledby="jastip-buka">
            <x-section-title id="jastip-buka">Jastip yang buka</x-section-title>
            <p class="mx-auto mt-3 max-w-md text-center text-sm text-ink-500">Yang paling cepat tutup ada di depan.</p>
            <div class="mt-10 grid gap-x-5 gap-y-12 {{ $gridClass($carousel->count()) }}">
                @foreach ($carousel as $trip)
                    <x-trip-card :trip="$trip" />
                @endforeach
            </div>
            <div class="mt-12 text-center">
                <x-button :href="route('trips.index')" variant="secondary">Lihat semua jastip</x-button>
            </div>
        </section>
    @endif

    {{-- Banner promo (gaya "New Collection" di referensi) — isi menyesuaikan role --}}
    @if ($role !== 'admin')
        <section class="mt-20 overflow-hidden rounded-3xl bg-gradient-to-br from-sun-100 via-ink-100 to-ink-200">
            <div class="grid items-center md:grid-cols-2">
                <div class="px-7 py-12 md:px-14">
                    <p class="font-display text-3xl font-light tracking-[0.2em] text-ink-800 md:text-4xl">{{ $role === 'seller' ? 'PUNYA RENCANA' : 'MAU BERANGKAT' }}</p>
                    <p class="font-display text-3xl font-medium tracking-[0.2em] text-ink-900 md:text-4xl">{{ $role === 'seller' ? 'PERJALANAN?' : 'KE LUAR KOTA?' }}</p>
                    <span class="mt-5 block h-0.5 w-16 bg-gold-500" aria-hidden="true"></span>
                    <p class="mt-4 max-w-md text-ink-700">
                        {{ $role === 'seller' ? 'Umumkan jastip barumu, tambahkan barang titipan, lalu publikasikan supaya pembeli bisa menitip.' : 'Buka jastip untuk perjalananmu. Pengajuan diperiksa admin dulu supaya pembeli percaya.' }}
                    </p>
                    <a href="{{ $role === 'seller' ? route('seller.trips.create') : (auth()->check() ? route('seller.apply') : route('register', ['as' => 'seller'])) }}"
                        class="group mt-7 inline-flex h-12 items-center gap-3 bg-ocean-900 px-7 text-sm font-semibold text-white transition-colors hover:bg-ocean-700">
                        {{ $role === 'seller' ? 'Buat jastip baru' : 'Ajukan jadi jastiper' }}
                        <x-icon name="arrow-right" class="size-4 transition-transform duration-300 group-hover:translate-x-1" />
                    </a>
                </div>
                <div class="px-7 pb-10 md:p-10">
                    <x-city-art :city="null" class="mx-auto h-56 w-full md:h-72" />
                </div>
            </div>
        </section>
    @endif

    @if ($popularCities->isNotEmpty())
        <section class="mt-20" aria-labelledby="kota-tujuan">
            <x-section-title id="kota-tujuan">Kota tujuan</x-section-title>
            <div class="mt-10 grid gap-x-5 gap-y-10 {{ $gridClass($popularCities->take(4)->count()) }}">
                @foreach ($popularCities->take(4) as $city)
                    <a href="{{ route('trips.index', ['city' => $city->id]) }}" class="group">
                        <div class="aspect-[4/5] overflow-hidden rounded-2xl bg-ink-100">
                            <x-city-art :city="$city->name" class="size-full transition-transform duration-700 ease-out group-hover:scale-105" />
                        </div>
                        <div class="mt-4 flex items-end justify-between gap-3">
                            <div>
                                <p class="font-display text-lg font-semibold uppercase tracking-[0.12em]">{{ \App\Support\Palette::shortCity($city->name) }}</p>
                                <p class="text-sm text-ink-500">{{ $city->open_trips }} jastip sedang buka</p>
                            </div>
                            <span class="grid size-10 shrink-0 place-items-center rounded-full border border-ink-300 transition-colors duration-300 group-hover:border-gold-500 group-hover:bg-gold-500"><x-icon name="arrow-right" class="size-4" /></span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Angka kepercayaan nyata; angka menghitung naik saat terlihat --}}
    @if ($trust['sellers'] > 0)
        <section class="mt-20 grid gap-10 border-t border-ink-200 pt-14 text-center md:grid-cols-3" aria-label="Kepercayaan">
            @foreach ([['value' => $trust['sellers'], 'label' => 'jastiper terverifikasi'], ['value' => $trust['completed'], 'label' => 'pesanan selesai']] as $stat)
                <div x-data="{ n: 0, t: {{ (int) $stat['value'] }},
                    run() { const s = performance.now(), d = 1400; const f = (x) => { const p = Math.min(1, (x - s) / d); this.n = Math.round(this.t * (1 - Math.pow(1 - p, 3))); if (p < 1) requestAnimationFrame(f); }; requestAnimationFrame(f); } }"
                    x-intersect.once="run()">
                    <p class="font-display text-6xl font-light tabular-nums text-ink-900"><span x-text="n.toLocaleString('id-ID')">{{ number_format($stat['value'], 0, ',', '.') }}</span></p>
                    <span class="mx-auto mt-3 block h-0.5 w-10 bg-gold-500" aria-hidden="true"></span>
                    <p class="mt-3 text-sm text-ink-600">{{ $stat['label'] }}</p>
                </div>
            @endforeach
            <div>
                <p class="font-display text-6xl font-light tabular-nums text-ink-900">{{ $trust['rating'] > 0 ? number_format($trust['rating'], 1) : '—' }}</p>
                <span class="mx-auto mt-3 block h-0.5 w-10 bg-gold-500" aria-hidden="true"></span>
                <p class="mt-3 text-sm text-ink-600"><span class="text-[#E5A100]">★★★★★</span> rata-rata ulasan</p>
            </div>
        </section>
    @endif
</x-app-layout>
