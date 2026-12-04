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
<body class="min-h-screen bg-ink-50 font-sans text-ink-900 antialiased">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Langsung ke konten</a>

    {{-- Header (DESIGN.md revisi 6): logo kiri, menu tengah, tombol pil kanan --}}
    <header class="sticky top-0 z-40 border-b border-ink-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex h-[4.25rem] max-w-6xl items-center gap-6 px-4 md:px-6">
            <a href="{{ match ($role) { 'seller' => route('seller.dashboard'), 'admin' => route('admin.dashboard'), default => url('/') } }}" class="shrink-0"><x-logo /></a>
            @if (in_array($role, ['seller', 'admin'], true))
                <span class="hidden rounded-full bg-sun-200 px-2.5 py-0.5 text-xs font-semibold text-ocean-800 sm:inline">{{ $role === 'seller' ? 'Penjual' : 'Admin' }}</span>
            @endif

            <nav class="mx-auto hidden items-center gap-1 md:flex" aria-label="Menu utama">
                @foreach ($nav as $item)
                    <a href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif
                        class="rounded-full px-3.5 py-2 text-sm font-medium transition-colors {{ $item['active'] ? 'bg-sun-200 text-ink-900' : 'text-ink-600 hover:text-ink-900' }}">{{ $item['label'] }}</a>
                @endforeach
            </nav>

            <div class="ml-auto flex items-center gap-2 md:ml-0">
                @auth
                    <livewire:notification-bell />

                    <div x-data="{ open: false }" class="relative">
                        <button type="button" x-on:click="open = !open" x-on:click.outside="open = false"
                            class="inline-flex h-10 items-center gap-2 rounded-full border border-ink-300 pl-1 pr-3 text-sm font-medium text-ink-900 hover:border-ink-900"
                            :aria-expanded="open" aria-haspopup="menu">
                            <span class="grid size-8 place-items-center rounded-full bg-sun-200 text-xs font-bold text-ocean-800">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                            <span class="hidden max-w-28 truncate sm:inline">{{ \Illuminate\Support\Str::words($user->name, 1, '') }}</span>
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

                    @if ($role === 'buyer')
                        @php($cartCount = app(\App\Services\CartService::class)->count($user))
                        <a href="{{ route('cart') }}" class="hidden h-10 items-center gap-2 rounded-full bg-ocean-900 px-4 text-sm font-semibold text-white hover:bg-ocean-700 sm:inline-flex"
                            x-data="{ count: {{ $cartCount }} }" x-on:cart-updated.window="count = $event.detail.count ?? count">
                            <x-icon name="shopping-bag" class="size-4" /> Keranjang (<span x-text="count">{{ $cartCount }}</span>)
                        </a>
                        <a href="{{ route('cart') }}" class="grid size-10 place-items-center rounded-full bg-ocean-900 text-white sm:hidden" aria-label="Keranjang">
                            <x-icon name="shopping-bag" class="size-4" />
                        </a>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="inline-flex h-10 items-center rounded-full border border-ink-300 px-4 text-sm font-medium hover:border-ink-900">Masuk</a>
                    <x-button :href="route('register')" size="sm" class="h-10">Daftar</x-button>
                @endauth
            </div>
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

    <footer class="mt-16 border-t border-ink-200 bg-white pb-24 md:pb-0">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-12 sm:grid-cols-2 md:grid-cols-[1.4fr_1fr_1fr_1fr] md:px-6">
            <div>
                <x-logo />
                <p class="mt-3 max-w-xs text-sm text-ink-600">Titip barang dari kota lain lewat jastiper yang sudah diperiksa admin. Tanpa komisi, uang langsung ke jastiper.</p>
            </div>
            <div>
                <p class="text-sm font-bold">Untuk pembeli</p>
                <ul class="mt-3 space-y-2 text-sm text-ink-600">
                    <li><a href="{{ route('trips.index') }}" class="hover:text-ink-900">Cari jastip</a></li>
                    <li><a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="hover:text-ink-900">Pesanan saya</a></li>
                    <li><a href="{{ route('register') }}" class="hover:text-ink-900">Daftar akun</a></li>
                </ul>
            </div>
            <div>
                <p class="text-sm font-bold">Untuk jastiper</p>
                <ul class="mt-3 space-y-2 text-sm text-ink-600">
                    <li><a href="{{ auth()->check() ? route('seller.apply') : route('register', ['as' => 'seller']) }}" class="hover:text-ink-900">Ajukan jadi jastiper</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-ink-900">Masuk ke toko</a></li>
                </ul>
            </div>
            <div>
                <p class="text-sm font-bold">Bantuan</p>
                <ul class="mt-3 space-y-2 text-sm text-ink-600">
                    <li><a href="{{ auth()->check() ? route('chat.index') : route('login') }}" class="hover:text-ink-900">Hubungi admin</a></li>
                    <li><a href="{{ route('legal.terms') }}" class="hover:text-ink-900">Syarat &amp; Ketentuan</a></li>
                    <li><a href="{{ route('legal.privacy') }}" class="hover:text-ink-900">Kebijakan Privasi</a></li>
                </ul>
            </div>
        </div>
        <div class="mx-auto flex max-w-6xl flex-wrap justify-between gap-2 border-t border-ink-200 px-4 py-5 text-xs text-ink-500 md:px-6">
            <p>© {{ now('Asia/Jakarta')->year }} JastipKu. Semua hak dilindungi.</p>
            <p>Dibuat di Indonesia</p>
        </div>
    </footer>

    {{-- Navigasi bawah (HP): menu yang sama dengan header, sesuai role --}}
    @php($tabs = $role === 'guest' ? [...$nav, ['label' => 'Masuk', 'icon' => 'user', 'href' => route('login'), 'active' => request()->is('login')]] : [...$nav, ['label' => 'Akun', 'icon' => 'user', 'href' => route('profile.edit'), 'active' => request()->is('profile*')]])
    <nav class="fixed inset-x-3 bottom-3 z-40 rounded-2xl border border-ink-200 bg-white shadow-lg md:hidden" aria-label="Navigasi bawah">
        <div class="grid" style="grid-template-columns: repeat({{ count($tabs) }}, minmax(0, 1fr))">
            @foreach ($tabs as $tab)
                <a href="{{ $tab['href'] }}" @if ($tab['active']) aria-current="page" @endif
                    class="flex h-16 flex-col items-center justify-center gap-0.5 text-[11px] font-medium transition-colors {{ $tab['active'] ? 'text-ocean-900' : 'text-ink-500 hover:text-ink-900' }}">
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
