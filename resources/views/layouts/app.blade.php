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

    <header class="sticky top-0 z-40 border-b border-ink-200 bg-white">
        <div class="mx-auto flex h-16 max-w-6xl items-center gap-4 px-4 md:px-6">
            <a href="{{ match ($role) { 'seller' => route('seller.dashboard'), 'admin' => route('admin.dashboard'), default => url('/') } }}" class="shrink-0"><x-logo /></a>

            @if ($role === 'seller')
                <span class="hidden rounded-md bg-ocean-50 px-2 py-0.5 text-xs font-semibold text-ocean-800 sm:inline">Penjual</span>
            @elseif ($role === 'admin')
                <span class="hidden rounded-md bg-ink-900 px-2 py-0.5 text-xs font-semibold text-white sm:inline">Admin</span>
            @endif

            <nav class="ml-4 hidden items-center gap-1 text-sm font-medium md:flex" aria-label="Menu utama">
                @foreach ($nav as $item)
                    <a href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif
                        class="rounded-lg px-3 py-2 transition-colors {{ $item['active'] ? 'bg-ocean-50 text-ocean-800' : 'text-ink-700 hover:bg-ink-100' }}">{{ $item['label'] }}</a>
                @endforeach
            </nav>

            <div class="ml-auto flex items-center gap-1">
                @if ($role === 'buyer')
                    @php($cartCount = app(\App\Services\CartService::class)->count($user))
                    <a href="{{ route('cart') }}" class="relative grid size-11 place-items-center rounded-lg text-ink-700 hover:bg-ink-100"
                        x-data="{ count: {{ $cartCount }} }" x-on:cart-updated.window="count = $event.detail.count ?? count">
                        <x-icon name="shopping-bag" label="Keranjang" />
                        <span x-show="count > 0" x-text="count" {{ $cartCount ? '' : 'x-cloak' }}
                            class="absolute right-1 top-1 grid min-w-5 place-items-center rounded-full bg-bloom-600 px-1 text-[11px] font-bold leading-5 text-white">{{ $cartCount }}</span>
                    </a>
                @endif

                @auth
                    <livewire:notification-bell />

                    <div x-data="{ open: false }" class="relative">
                        <button type="button" x-on:click="open = !open" x-on:click.outside="open = false"
                            class="flex h-11 items-center gap-2 rounded-lg px-2 text-sm font-medium text-ink-700 hover:bg-ink-100"
                            :aria-expanded="open" aria-haspopup="menu" aria-label="Menu akun">
                            <span class="grid size-8 place-items-center rounded-full bg-ocean-700 font-semibold text-white">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                            <span class="hidden max-w-32 truncate lg:inline">{{ $user->name }}</span>
                            <x-icon name="chevron-down" class="size-4" />
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity role="menu"
                            class="absolute right-0 mt-2 w-56 rounded-xl bg-white p-1 text-sm shadow-lg ring-1 ring-ink-200">
                            <p class="truncate px-3 py-2 text-xs text-ink-600">{{ $user->email }}</p>
                            @foreach ($accountMenu as [$label, $href])
                                <a href="{{ $href }}" class="block rounded-lg px-3 py-2 hover:bg-ink-100" role="menuitem">{{ $label }}</a>
                            @endforeach
                            <form method="POST" action="{{ route('logout') }}" class="border-t border-ink-100 pt-1">
                                @csrf
                                <button class="block w-full rounded-lg px-3 py-2 text-left text-bloom-700 hover:bg-bloom-50" role="menuitem">Keluar</button>
                            </form>
                        </div>
                    </div>
                @else
                    <x-button :href="route('login')" variant="ghost" size="sm">Masuk</x-button>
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
    <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-ink-200 bg-white md:hidden" aria-label="Navigasi bawah">
        <div class="grid" style="grid-template-columns: repeat({{ count($tabs) }}, minmax(0, 1fr))">
            @foreach ($tabs as $tab)
                <a href="{{ $tab['href'] }}" @if ($tab['active']) aria-current="page" @endif
                    class="flex h-16 flex-col items-center justify-center gap-0.5 text-[11px] font-semibold transition-colors {{ $tab['active'] ? 'text-ocean-700' : 'text-ink-600 hover:text-ocean-700' }}">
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
