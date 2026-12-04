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

    {{-- Header butik (DESIGN.md revisi 5): bar petrol tipis + menu kiri, logo tengah, akun kanan --}}
    <div class="bg-ocean-600 text-ink-50">
        <p class="mx-auto max-w-6xl px-4 py-2 text-center text-[0.7rem] tracking-[0.12em] md:px-6">Pengiriman ke seluruh Indonesia &nbsp;/&nbsp; uang ditransfer langsung ke jastiper</p>
    </div>
    <header class="sticky top-0 z-40 border-b border-ink-300 bg-ink-50">
        <div class="mx-auto grid h-16 max-w-6xl grid-cols-[1fr_auto_1fr] items-center gap-4 px-4 md:px-6">
            <nav class="hidden items-center gap-6 md:flex" aria-label="Menu utama">
                @foreach ($nav as $item)
                    <a href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif
                        class="border-b py-1 text-[0.72rem] uppercase tracking-[0.14em] transition-colors {{ $item['active'] ? 'border-ink-900 text-ink-900' : 'border-transparent text-ink-600 hover:text-ink-900' }}">{{ $item['label'] }}</a>
                @endforeach
            </nav>
            <span class="md:hidden"></span>

            <a href="{{ match ($role) { 'seller' => route('seller.dashboard'), 'admin' => route('admin.dashboard'), default => url('/') } }}" class="justify-self-center">
                <x-logo />
                @if (in_array($role, ['seller', 'admin'], true))
                    <span class="mt-0.5 block text-center text-[0.6rem] uppercase tracking-[0.2em] text-ink-500">{{ $role === 'seller' ? 'Penjual' : 'Admin' }}</span>
                @endif
            </a>

            <div class="flex items-center justify-end gap-1">
                @if ($role === 'buyer')
                    @php($cartCount = app(\App\Services\CartService::class)->count($user))
                    <a href="{{ route('cart') }}" class="relative grid size-10 place-items-center text-ink-800 hover:text-ocean-600"
                        x-data="{ count: {{ $cartCount }} }" x-on:cart-updated.window="count = $event.detail.count ?? count">
                        <x-icon name="shopping-bag" label="Keranjang" class="size-5" />
                        <span x-show="count > 0" x-text="count" {{ $cartCount ? '' : 'x-cloak' }}
                            class="absolute right-0.5 top-1 grid min-w-4 place-items-center rounded-full bg-ocean-600 px-1 text-[10px] leading-4 text-white">{{ $cartCount }}</span>
                    </a>
                @endif

                @auth
                    <livewire:notification-bell />

                    <div x-data="{ open: false }" class="relative">
                        <button type="button" x-on:click="open = !open" x-on:click.outside="open = false"
                            class="grid size-10 place-items-center text-ink-800 hover:text-ocean-600"
                            :aria-expanded="open" aria-haspopup="menu" aria-label="Menu akun {{ $user->name }}">
                            <x-icon name="user" class="size-5" />
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity role="menu"
                            class="absolute right-0 mt-2 w-60 border border-ink-300 bg-white p-1 text-sm shadow-lg">
                            <p class="px-3 pb-1 pt-2 font-medium text-ink-900">{{ $user->name }}</p>
                            <p class="truncate px-3 pb-2 text-xs text-ink-500">{{ $user->email }}</p>
                            @foreach ($accountMenu as [$label, $href])
                                <a href="{{ $href }}" class="block px-3 py-2 hover:bg-sun-100" role="menuitem">{{ $label }}</a>
                            @endforeach
                            <form method="POST" action="{{ route('logout') }}" class="border-t border-ink-200 pt-1">
                                @csrf
                                <button class="block w-full px-3 py-2 text-left text-bloom-700 hover:bg-bloom-50" role="menuitem">Keluar</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="px-2 text-[0.72rem] uppercase tracking-[0.14em] text-ink-700 hover:text-ink-900">Masuk</a>
                    <x-button :href="route('register')" size="sm">Daftar</x-button>
                @endauth
            </div>
        </div>
    </header>

    @isset($header)
        <div class="border-b border-ink-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 py-4 md:px-6">{{ $header }}</div>
        </div>
    @endisset

    <main id="konten" class="mx-auto max-w-6xl px-4 pb-8 pt-6 md:px-6 md:pb-12">
        {{ $slot }}
    </main>

    <footer class="mx-auto max-w-6xl px-4 pb-28 text-xs text-ink-600 md:px-6 md:pb-8">
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-ink-200 pt-4">
            <p>© {{ now('Asia/Jakarta')->year }} JastipKu · tanpa komisi, transfer langsung ke jastiper.</p>
            <nav class="flex gap-4" aria-label="Tautan legal">
                <a href="{{ route('legal.terms') }}" class="hover:text-ocean-700 hover:underline">Syarat &amp; Ketentuan</a>
                <a href="{{ route('legal.privacy') }}" class="hover:text-ocean-700 hover:underline">Kebijakan Privasi</a>
            </nav>
        </div>
    </footer>

    {{-- Navigasi bawah (HP): menu yang sama dengan header, sesuai role --}}
    @php($tabs = $role === 'guest' ? [...$nav, ['label' => 'Masuk', 'icon' => 'user', 'href' => route('login'), 'active' => request()->is('login')]] : [...$nav, ['label' => 'Akun', 'icon' => 'user', 'href' => route('profile.edit'), 'active' => request()->is('profile*')]])
    <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-ink-300 bg-ink-50 md:hidden" aria-label="Navigasi bawah">
        <div class="grid" style="grid-template-columns: repeat({{ count($tabs) }}, minmax(0, 1fr))">
            @foreach ($tabs as $tab)
                <a href="{{ $tab['href'] }}" @if ($tab['active']) aria-current="page" @endif
                    class="flex h-16 flex-col items-center justify-center gap-1 text-[10px] uppercase tracking-[0.1em] transition-colors {{ $tab['active'] ? 'text-ocean-600' : 'text-ink-500 hover:text-ink-900' }}">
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
