@php
    $role = auth()->user()?->isAdmin() ? 'admin' : (auth()->user()?->isSeller() ? 'seller' : (auth()->check() ? 'buyer' : 'guest'));
    $carousel = $closingSoon->merge($latest)->unique('id')->values()->take(8);
    $steps = [
        ['title' => 'Pilih jastip', 'text' => 'Cari jastiper yang sedang berangkat ke kota tujuanmu.'],
        ['title' => 'Titip & bayar', 'text' => 'Masukkan barang ke keranjang, transfer langsung ke jastiper.'],
        ['title' => 'Jastiper belanja', 'text' => 'Struk diunggah; harga aktual & ongkir dikonfirmasi dulu.'],
        ['title' => 'Barang tiba', 'text' => 'Ambil di titik ambil atau terima lewat kurir, lalu beri ulasan.'],
    ];
@endphp
<x-app-layout title="Beranda">
    <h1 class="sr-only">JastipKu — titip oleh-oleh dari kota mana saja</h1>

    {{-- Banner admin: geser otomatis tiap 5 detik + bisa digeser manual (sentuh/tombol) --}}
    @if ($banners->isNotEmpty())
        <section aria-label="Promo dan pengumuman" class="group/banner relative"
            x-data="{ i: 0, n: {{ $banners->count() }}, timer: null,
                w() { return this.$refs.track.clientWidth },
                go(k) { this.i = (k + this.n) % this.n; this.$refs.track.scrollTo({ left: this.i * this.w(), behavior: 'smooth' }) },
                start() { this.stop(); if (this.n > 1 && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches) { this.timer = setInterval(() => this.go(this.i + 1), 5000) } },
                stop() { clearInterval(this.timer) },
                sync() { this.i = Math.round(this.$refs.track.scrollLeft / this.w()) } }"
            x-init="start()" x-on:mouseenter="stop()" x-on:mouseleave="start()" x-on:focusin="stop()" x-on:focusout="start()">
            <div x-ref="track" x-on:scroll.debounce.120ms="sync()" x-on:touchstart.passive="stop()" x-on:touchend.passive="start()"
                class="flex snap-x snap-mandatory overflow-x-auto rounded-3xl [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                @foreach ($banners as $idx => $banner)
                    @php($tag = $banner->link_url ? 'a' : 'div')
                    <{{ $tag }} @if ($banner->link_url) href="{{ $banner->link_url }}" @endif
                        class="relative block aspect-[16/9] w-full shrink-0 snap-center bg-mist-100 sm:aspect-[8/3]"
                        aria-roledescription="slide" aria-label="{{ $idx + 1 }} dari {{ $banners->count() }}{{ $banner->title ? ': '.$banner->title : '' }}">
                        <img src="{{ $banner->url() }}" alt="{{ $banner->title ?: 'Banner promo' }}" class="size-full object-cover" @if ($idx > 0) loading="lazy" @endif>
                    </{{ $tag }}>
                @endforeach
            </div>

            @if ($banners->count() > 1)
                <button type="button" x-on:click="go(i - 1)" class="absolute left-3 top-1/2 hidden size-10 -translate-y-1/2 place-items-center rounded-full bg-white text-ink-900 shadow-md transition-opacity hover:bg-ink-50 sm:grid md:opacity-0 md:group-hover/banner:opacity-100 md:focus:opacity-100" aria-label="Banner sebelumnya">
                    <x-icon name="arrow-left" class="size-4" />
                </button>
                <button type="button" x-on:click="go(i + 1)" class="absolute right-3 top-1/2 hidden size-10 -translate-y-1/2 place-items-center rounded-full bg-white text-ink-900 shadow-md transition-opacity hover:bg-ink-50 sm:grid md:opacity-0 md:group-hover/banner:opacity-100 md:focus:opacity-100" aria-label="Banner berikutnya">
                    <x-icon name="arrow-right" class="size-4" />
                </button>
                <div class="absolute bottom-3 left-5 flex gap-1.5" role="tablist" aria-label="Pilih banner">
                    @foreach ($banners as $idx => $banner)
                        <button type="button" role="tab" x-on:click="go({{ $idx }})" :aria-selected="i === {{ $idx }}" aria-label="Banner {{ $idx + 1 }}"
                            class="h-1.5 rounded-full transition-all duration-300" :class="i === {{ $idx }} ? 'w-6 bg-white' : 'w-1.5 bg-white/60'"></button>
                    @endforeach
                </div>
            @endif
        </section>
    @else
        {{-- Banner bawaan selama admin belum mengunggah banner --}}
        <section class="flex min-h-[15rem] flex-col justify-center rounded-3xl bg-ocean-800 px-7 py-10 text-white md:px-12">
            <p class="max-w-xl font-display text-3xl font-bold leading-tight md:text-5xl">Titip oleh-oleh dari kota mana saja</p>
            <p class="mt-3 max-w-lg text-mist-100">Jastiper yang sedang berangkat siap membelikan barang titipanmu. Bayar langsung ke mereka, pantau sampai tiba.</p>
            <a href="{{ route('trips.index') }}" class="mt-6 inline-flex h-11 w-fit items-center gap-2 rounded-full bg-coral-500 px-6 text-sm font-semibold text-ink-900 hover:bg-coral-400">
                Cari jastip <x-icon name="arrow-right" class="size-4" />
            </a>
        </section>
    @endif

    {{-- Satu-satunya kotak cari, di bawah banner --}}
    <form action="{{ route('trips.index') }}" method="GET" role="search" class="mt-5 flex h-14 items-center rounded-full border border-ink-300 bg-white pl-5 pr-1.5 focus-within:border-ink-900">
        <x-icon name="magnifying-glass" class="size-5 text-ink-500" />
        <label for="home-q" class="sr-only">Cari kota tujuan atau barang</label>
        <input id="home-q" name="q" type="search" placeholder="Cari kota tujuan atau barang, mis. bakpia Jogja"
            class="h-full min-w-0 flex-1 border-0 bg-transparent px-3 text-sm placeholder:text-ink-500 focus:ring-0">
        <button class="h-11 rounded-full bg-ocean-900 px-6 text-sm font-semibold text-white hover:bg-ocean-700">Cari</button>
    </form>

    @if ($popularCities->isNotEmpty())
        <nav class="mt-4 flex flex-wrap items-center gap-2" aria-label="Kota tujuan populer">
            <span class="text-sm text-ink-500">Populer:</span>
            @foreach ($popularCities as $city)
                <a href="{{ route('trips.index', ['city' => $city->id]) }}" class="rounded-full border border-ink-200 bg-white px-3.5 py-1.5 text-sm text-ink-800 transition-colors hover:border-coral-500 hover:text-coral-700">{{ \App\Support\Palette::shortCity($city->name) }}</a>
            @endforeach
        </nav>
    @endif

    @if ($carousel->isEmpty())
        <x-empty-state icon="map-pin" title="Belum ada jastip yang buka"
            description="Jastip dari para jastiper muncul di sini begitu mereka mengumumkan perjalanan." class="mt-12" />
    @else
        <section class="mt-12" aria-labelledby="jastip-buka">
            <div class="mb-5 flex items-end justify-between gap-4">
                <div>
                    <h2 id="jastip-buka" class="text-2xl font-bold">Jastip yang sedang buka</h2>
                    <p class="text-sm text-ink-500">Yang paling cepat tutup ada di depan.</p>
                </div>
                <a href="{{ route('trips.index') }}" class="shrink-0 text-sm font-semibold text-coral-700 hover:underline">Lihat semua</a>
            </div>
            <div class="grid grid-cols-1 gap-x-5 gap-y-10 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($carousel as $trip)
                    <x-trip-card :trip="$trip" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($products->isNotEmpty())
        <section class="mt-14" aria-labelledby="barang-titipan">
            <div class="mb-5 flex items-end justify-between gap-4">
                <div>
                    <h2 id="barang-titipan" class="text-2xl font-bold">Barang yang bisa dititip</h2>
                    <p class="text-sm text-ink-500">Dari jastip yang masih menerima pesanan. Harga adalah estimasi + fee jastip.</p>
                </div>
                <a href="{{ route('trips.index') }}" class="shrink-0 text-sm font-semibold text-coral-700 hover:underline">Cari barang</a>
            </div>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($popularCities->isNotEmpty())
        <section class="mt-14" aria-labelledby="kota-tujuan">
            <h2 id="kota-tujuan" class="mb-5 text-2xl font-bold">Kota tujuan</h2>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($popularCities->take(6) as $city)
                    <a href="{{ route('trips.index', ['city' => $city->id]) }}" class="group rounded-2xl bg-mist-100 p-5 transition-colors hover:bg-ocean-800 hover:text-white">
                        <p class="font-display text-lg font-bold">{{ \App\Support\Palette::shortCity($city->name) }}</p>
                        <p class="mt-1 text-sm text-ink-600 group-hover:text-mist-200">{{ $city->open_trips }} jastip buka</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="mt-14 rounded-3xl bg-mist-50 p-6 md:p-10" aria-labelledby="cara-kerja">
        <h2 id="cara-kerja" class="text-2xl font-bold">Cara kerja jastip</h2>
        <p class="text-sm text-ink-500">Bukan jual beli biasa: barang dibelikan jastiper saat mereka berada di kota tujuan.</p>
        <ol class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($steps as $n => $step)
                <li>
                    <span class="grid size-9 place-items-center rounded-full bg-ocean-900 text-sm font-bold text-white">{{ $n + 1 }}</span>
                    <p class="mt-3 font-semibold">{{ $step['title'] }}</p>
                    <p class="text-sm text-ink-600">{{ $step['text'] }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <div class="mt-14 grid gap-5 md:grid-cols-[1.4fr_1fr]">
        @if ($role !== 'admin')
            <section class="flex flex-col justify-between gap-6 rounded-3xl bg-ocean-900 p-7 text-white md:p-10">
                <div>
                    <h2 class="text-2xl font-bold">{{ $role === 'seller' ? 'Punya rencana perjalanan?' : 'Mau berangkat ke luar kota?' }}</h2>
                    <p class="mt-2 max-w-lg text-mist-100">
                        {{ $role === 'seller' ? 'Umumkan jastip baru, tambahkan barang titipan, lalu publikasikan supaya pembeli bisa menitip.' : 'Buka jastip untuk perjalananmu dan dapatkan fee dari setiap barang. Pengajuan diperiksa admin dulu.' }}
                    </p>
                </div>
                <a href="{{ $role === 'seller' ? route('seller.trips.create') : (auth()->check() ? route('seller.apply') : route('register', ['as' => 'seller'])) }}"
                    class="inline-flex h-11 w-fit items-center gap-2 rounded-full bg-coral-500 px-6 text-sm font-semibold text-ink-900 hover:bg-coral-400">
                    {{ $role === 'seller' ? 'Buat jastip baru' : 'Ajukan jadi jastiper' }} <x-icon name="arrow-right" class="size-4" />
                </a>
            </section>
        @endif
        @if ($trust['sellers'] > 0)
            <section class="grid grid-cols-3 content-center gap-4 rounded-3xl border border-ink-200 p-7 md:p-10 {{ $role === 'admin' ? 'md:col-span-2' : '' }}" aria-label="Kepercayaan">
                <div><p class="font-display text-3xl font-bold">{{ number_format($trust['sellers'], 0, ',', '.') }}</p><p class="text-sm text-ink-600">jastiper terverifikasi</p></div>
                <div><p class="font-display text-3xl font-bold">{{ number_format($trust['completed'], 0, ',', '.') }}</p><p class="text-sm text-ink-600">pesanan selesai</p></div>
                <div><p class="font-display text-3xl font-bold">{{ $trust['rating'] > 0 ? number_format($trust['rating'], 1) : '—' }}</p><p class="text-sm text-ink-600"><span class="text-[#E5A100]">★</span> rata-rata ulasan</p></div>
            </section>
        @endif
    </div>
</x-app-layout>
