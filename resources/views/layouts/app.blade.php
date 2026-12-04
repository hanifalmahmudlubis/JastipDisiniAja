@php
    // Menu per role (revisi 4 Des 2026): tiap role hanya melihat yang memang bisa ia pakai.
    $user = auth()->user();
    $role = ! $user ? 'guest' : ($user->isAdmin() ? 'admin' : ($user->isSeller() ? 'seller' : 'buyer'));

    $nav = match ($role) {
        'guest' => [
            ['label' => 'Beranda', 'icon' => 'home', 'href' => url('/'), 'active' => request()->is('/')],
            ['label' => 'Cari Jastip', 'icon' => 'magnifying-glass', 'href' => route('trips.index'), 'active' => request()->is('trips*')],
        ],
        'buyer' => [
            ['label' => 'Beranda', 'icon' => 'home', 'href' => url('/'), 'active' => request()->is('/')],
            ['label' => 'Cari Jastip', 'icon' => 'magnifying-glass', 'href' => route('trips.index'), 'active' => request()->is('trips*')],
            ['label' => 'Pesanan Saya', 'icon' => 'receipt', 'href' => route('orders.index'), 'active' => request()->is('orders*', 'cart', 'checkout*')],
            ['label' => 'Chat', 'icon' => 'chat', 'href' => route('chat.index'), 'active' => request()->is('chat*')],
        ],
        'seller' => [
            ['label' => 'Toko Saya', 'icon' => 'building-storefront', 'href' => route('seller.dashboard'), 'active' => request()->is('seller')],
            ['label' => 'Pesanan Masuk', 'icon' => 'receipt', 'href' => route('seller.orders.index'), 'active' => request()->is('seller/orders*')],
            ['label' => 'Jastip Saya', 'icon' => 'calendar', 'href' => route('seller.trips.index'), 'active' => request()->is('seller/trips*')],
            ['label' => 'Chat', 'icon' => 'chat', 'href' => route('chat.index'), 'active' => request()->is('chat*')],
        ],
        'admin' => [
            ['label' => 'Panel Admin', 'icon' => 'chart-bar', 'href' => route('admin.dashboard'), 'active' => request()->is('admin*')],
            ['label' => 'Chat', 'icon' => 'chat', 'href' => route('chat.index'), 'active' => request()->is('chat*')],
        ],
    };

    $accountMenu = match ($role) {
        'buyer' => [
            ['Profil & keamanan', route('profile.edit')],
            ['Buku alamat', route('addresses.index')],
            ['Jadi jastiper', route('seller.apply')],
        ],
        'seller' => [
            ['Titik ambil', route('seller.pickup-points.index')],
            ['Ulasan pembeli', route('seller.reviews.index')],
            ['Profil & keamanan', route('profile.edit')],
            ['Lihat katalog publik', route('trips.index')],
        ],
        'admin' => [
            ['Profil & keamanan', route('profile.edit')],
        ],
        default => [],
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title ?? null])
</head>
<body class="min-h-screen bg-white font-sans text-ink-900 antialiased">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Langsung ke konten</a>

    {{-- Ticker kata bergerak (DESIGN.md revisi 8 "Etalase"); berhenti saat disorot kursor --}}
    @php($ticker = ['Jastiper diperiksa admin', 'Uang langsung ke jastiper', 'Pantau pesanan sampai tiba', 'Tanpa komisi'])
    <div class="overflow-hidden bg-ocean-900 text-xs text-ink-200" role="note" aria-label="Keunggulan JastipKu">
        <div class="flex w-max animate-marquee-fast py-2 hover:[animation-play-state:paused]">
            @foreach ([1, 2] as $copy)
                <div class="flex shrink-0 items-center" @if ($copy === 2) aria-hidden="true" @endif>
                    @foreach (array_merge($ticker, $ticker) as $item)
                        <span class="flex items-center gap-8 px-8"><span>{{ $item }}</span><span class="size-1 rounded-full bg-gold-500"></span></span>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>

    {{-- Header: ikon cari kiri, logo tengah, akun kanan; menu di baris kedua --}}
    <header class="sticky top-0 z-40 border-b border-ink-200 bg-white/95 backdrop-blur" x-data="{ search: false }" x-on:keydown.escape.window="search = false">
        <div class="mx-auto grid h-16 max-w-6xl grid-cols-[1fr_auto_1fr] items-center px-4 md:px-6">
            <div class="flex items-center">
                <button type="button" x-on:click="search = ! search; $nextTick(() => $refs.q?.focus())" class="grid size-10 place-items-center rounded-full text-ink-800 transition-colors hover:bg-ink-100" :aria-expanded="search" aria-label="Cari">
                    <x-icon name="magnifying-glass" class="size-5" />
                </button>
            </div>

            <a href="{{ match ($role) { 'seller' => route('seller.dashboard'), 'admin' => route('admin.dashboard'), default => url('/') } }}" class="text-center">
                <x-logo />
                @if (in_array($role, ['seller', 'admin'], true))
                    <span class="mt-1 block text-[0.62rem] font-medium tracking-[0.3em] text-gold-700">{{ $role === 'seller' ? 'PENJUAL' : 'ADMIN' }}</span>
                @endif
            </a>

            <div class="flex items-center justify-end gap-1">
                @auth
                    @if ($role === 'buyer')
                        @php($cartCount = app(\App\Services\CartService::class)->count($user))
                        <a href="{{ route('cart') }}" class="relative grid size-10 place-items-center rounded-full text-ink-800 transition-colors hover:bg-ink-100"
                            x-data="{ count: {{ $cartCount }} }" x-on:cart-updated.window="count = $event.detail.count ?? count" aria-label="Keranjang">
                            <x-icon name="shopping-bag" class="size-5" />
                            <span x-show="count > 0" x-text="count" {{ $cartCount ? '' : 'x-cloak' }}
                                class="absolute right-0 top-0 grid min-w-4 place-items-center rounded-full bg-gold-500 px-1 text-[10px] font-bold leading-4 text-ink-900">{{ $cartCount }}</span>
                        </a>
                    @endif

                    <livewire:notification-bell />

                    <div x-data="{ open: false }" class="relative">
                        <button type="button" x-on:click="open = !open" x-on:click.outside="open = false"
                            class="grid size-10 place-items-center rounded-full bg-ocean-900 text-sm font-semibold text-white transition-colors hover:bg-ocean-700"
                            :aria-expanded="open" aria-haspopup="menu" aria-label="Menu akun {{ $user->name }}">
                            {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity role="menu"
                            class="absolute right-0 mt-2 w-60 rounded-2xl border border-ink-200 bg-white p-1.5 text-sm shadow-lg">
                            <p class="px-3 pb-0.5 pt-2 font-semibold text-ink-900">{{ $user->name }}</p>
                            <p class="truncate px-3 pb-2 text-xs text-ink-500">{{ $user->email }}</p>
                            @foreach ($accountMenu as [$label, $href])
                                <a href="{{ $href }}" class="block rounded-xl px-3 py-2 hover:bg-sun-100" role="menuitem">{{ $label }}</a>
                            @endforeach
                            <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-ink-200 pt-1">
                                @csrf
                                <button class="block w-full rounded-xl px-3 py-2 text-left text-bloom-700 hover:bg-bloom-50" role="menuitem">Keluar</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="px-3 text-sm font-medium text-ink-800 hover:text-ink-900">Masuk</a>
                    <x-button :href="route('register')" size="sm">Daftar</x-button>
                @endauth
            </div>
        </div>

        <nav class="hidden justify-center gap-9 pb-3 text-sm font-medium md:flex" aria-label="Menu utama">
            @foreach ($nav as $item)
                <a href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif
                    class="border-b-2 pb-1.5 transition-colors {{ $item['active'] ? 'border-gold-500 text-ink-900' : 'border-transparent text-ink-600 hover:border-ink-300 hover:text-ink-900' }}">{{ $item['label'] }}</a>
            @endforeach
        </nav>

        {{-- Panel pencarian (terbuka dari ikon cari) --}}
        <div x-show="search" x-cloak x-transition.opacity class="border-t border-ink-200 bg-white">
            <form action="{{ route('trips.index') }}" method="GET" role="search" class="mx-auto flex max-w-2xl items-center gap-3 px-4 py-4">
                <label for="header-q" class="sr-only">Cari kota tujuan atau barang</label>
                <input id="header-q" x-ref="q" name="q" type="search" placeholder="Cari kota tujuan atau barang, mis. bakpia"
                    class="h-12 min-w-0 flex-1 rounded-full border-ink-300 bg-ink-50 px-5 text-sm focus:border-ink-900 focus:ring-0">
                <x-button>Cari</x-button>
            </form>
        </div>
    </header>

    @isset($header)
        <div class="border-b border-ink-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 py-4 md:px-6">{{ $header }}</div>
        </div>
    @endisset

    <main id="konten" class="mx-auto max-w-6xl px-4 pt-6 md:px-6">
        {{ $slot }}
    </main>

    {{-- Footer gelap --}}
    <footer class="mt-20 bg-ocean-900 pb-24 text-ink-300 md:pb-0">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-14 sm:grid-cols-2 md:grid-cols-[1.5fr_1fr_1fr_1fr] md:px-6">
            <div>
                <x-logo class="text-white" />
                <p class="mt-4 max-w-xs text-sm leading-relaxed">Titip barang dari kota lain lewat jastiper yang sudah diperiksa admin. Tanpa komisi, uang langsung ke jastiper.</p>
            </div>
            <div>
                <p class="text-sm font-semibold text-white">Untuk pembeli</p>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('trips.index') }}" class="transition-colors hover:text-white">Cari jastip</a></li>
                    <li><a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="transition-colors hover:text-white">Pesanan saya</a></li>
                    <li><a href="{{ route('register') }}" class="transition-colors hover:text-white">Daftar akun</a></li>
                </ul>
            </div>
            <div>
                <p class="text-sm font-semibold text-white">Untuk jastiper</p>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ auth()->check() ? route('seller.apply') : route('register', ['as' => 'seller']) }}" class="transition-colors hover:text-white">Ajukan jadi jastiper</a></li>
                    <li><a href="{{ route('login') }}" class="transition-colors hover:text-white">Masuk ke toko</a></li>
                </ul>
            </div>
            <div>
                <p class="text-sm font-semibold text-white">Bantuan</p>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ auth()->check() ? route('chat.index') : route('login') }}" class="transition-colors hover:text-white">Hubungi admin</a></li>
                    <li><a href="{{ route('legal.terms') }}" class="transition-colors hover:text-white">Syarat &amp; Ketentuan</a></li>
                    <li><a href="{{ route('legal.privacy') }}" class="transition-colors hover:text-white">Kebijakan Privasi</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10">
            <div class="mx-auto flex max-w-6xl flex-wrap justify-between gap-2 px-4 py-5 text-xs text-ink-400 md:px-6">
                <p>© {{ now('Asia/Jakarta')->year }} JastipKu. Semua hak dilindungi.</p>
                <p>Dibuat di Indonesia</p>
            </div>
        </div>
    </footer>

    {{-- Navigasi bawah (HP): menu yang sama dengan header, sesuai role --}}
    @php($tabs = $role === 'guest' ? [...$nav, ['label' => 'Masuk', 'icon' => 'user', 'href' => route('login'), 'active' => request()->is('login')]] : [...$nav, ['label' => 'Akun', 'icon' => 'user', 'href' => route('profile.edit'), 'active' => request()->is('profile*')]])
    <nav class="fixed inset-x-3 bottom-3 z-40 rounded-2xl border border-ink-200 bg-white shadow-lg md:hidden" aria-label="Navigasi bawah">
        <div class="grid" style="grid-template-columns: repeat({{ count($tabs) }}, minmax(0, 1fr))">
            @foreach ($tabs as $tab)
                <a href="{{ $tab['href'] }}" @if ($tab['active']) aria-current="page" @endif
                    class="flex h-16 flex-col items-center justify-center gap-0.5 text-[11px] font-medium transition-colors {{ $tab['active'] ? 'text-ink-900 [&_svg]:text-gold-600' : 'text-ink-500 hover:text-ink-900' }}">
                    <x-icon :name="$tab['icon']" class="size-6" />
                    {{ $tab['label'] }}
                </a>
            @endforeach
        </div>
    </nav>

    <x-toast />
    @auth @unless ($role === 'admin') <x-report-modal /> @endunless @endauth
    @livewireScripts
    @stack('scripts')
</body>
</html>
