<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title ?? null])
</head>
<body class="min-h-screen bg-stone-50 font-sans text-stone-900 antialiased">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Langsung ke konten</a>

    @include('partials.backdrop')

    {{-- Header sticky (DESIGN.md §5.1) dengan strip gradasi bergerak (§2.6) --}}
    <header class="sticky top-0 z-40 border-b border-stone-200/70 bg-white/80 backdrop-blur-xl">
        <div aria-hidden="true" class="h-1 w-full bg-gradient-to-r from-teal-600 via-cyan-500 to-violet-600 bg-[length:200%_200%] animate-gradient-x"></div>
        <div class="mx-auto flex h-14 max-w-6xl items-center gap-3 px-4 md:px-6">
            <a href="{{ url('/') }}" class="shrink-0"><x-logo /></a>

            <nav class="ml-6 hidden items-center gap-1 text-sm font-medium md:flex" aria-label="Menu utama">
                <a href="{{ url('/') }}" class="rounded-lg px-3 py-2 hover:bg-stone-100 {{ request()->is('/') ? 'text-teal-700' : 'text-stone-700' }}">Beranda</a>
                <a href="{{ route('trips.index') }}" class="rounded-lg px-3 py-2 hover:bg-stone-100 {{ request()->is('trips*') ? 'text-teal-700' : 'text-stone-700' }}">Cari trip</a>
                @auth
                    @unless (auth()->user()->isSeller() || auth()->user()->isAdmin())
                        <a href="{{ route('seller.apply') }}" class="rounded-lg px-3 py-2 text-violet-700 hover:bg-violet-50">Jadi jastiper</a>
                    @endunless
                @endauth
                @auth
                    <a href="{{ route('orders.index') }}" class="rounded-lg px-3 py-2 hover:bg-stone-100 {{ request()->is('orders*') ? 'text-teal-700' : 'text-stone-700' }}">Pesanan</a>
                    @if (auth()->user()->isSeller())
                        <a href="{{ route('seller.dashboard') }}" class="rounded-lg px-3 py-2 text-stone-700 hover:bg-stone-100">Toko saya</a>
                    @endif
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="rounded-lg px-3 py-2 text-stone-700 hover:bg-stone-100">Admin</a>
                    @endif
                @endauth
            </nav>

            <div class="ml-auto flex items-center gap-1">
                @auth
                    @php
                        $cartCount = app(\App\Services\CartService::class)->count(auth()->user());
                    @endphp
                    <a href="{{ route('cart') }}" class="relative grid size-11 place-items-center rounded-lg text-stone-700 hover:bg-stone-100"
                        x-data="{ count: {{ $cartCount }}, bump: false }"
                        x-on:cart-updated.window="count = $event.detail.count ?? count; bump = true; setTimeout(() => bump = false, 400)">
                        <x-icon name="shopping-bag" label="Keranjang" />
                        <span x-show="count > 0" x-text="count" :class="bump && 'animate-pop'" {{ $cartCount ? '' : 'x-cloak' }}
                            class="absolute right-1 top-1 grid min-w-5 place-items-center rounded-full bg-gradient-to-r from-rose-600 to-fuchsia-600 px-1 text-[11px] font-bold leading-5 text-white">{{ $cartCount }}</span>
                    </a>
                    <livewire:notification-bell />

                    @php
                        $unreadChat = app(\App\Services\ChatService::class)->unreadCount(auth()->user());
                    @endphp
                    <a href="{{ route('chat.index') }}" class="relative grid size-11 place-items-center rounded-lg text-stone-700 hover:bg-stone-100">
                        <x-icon name="chat" label="Chat" />
                        @if ($unreadChat > 0)
                            <span class="absolute right-1 top-1 grid min-w-5 place-items-center rounded-full bg-gradient-to-r from-teal-700 to-violet-700 px-1 text-[11px] font-bold leading-5 text-white animate-pop">{{ $unreadChat }}</span>
                        @endif
                    </a>
                    <div x-data="{ open: false }" class="relative hidden md:block">
                        <button type="button" x-on:click="open = !open" x-on:click.outside="open = false"
                            class="flex h-11 items-center gap-2 rounded-lg px-2 text-sm font-medium text-stone-700 hover:bg-stone-100"
                            :aria-expanded="open" aria-haspopup="menu">
                            <span class="grid size-8 place-items-center rounded-full bg-teal-50 font-semibold text-teal-700">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                            <x-icon name="chevron-down" class="size-4" />
                        </button>
                        <div x-show="open" x-cloak x-transition.origin.top.right role="menu"
                            class="absolute right-0 mt-2 w-52 rounded-xl bg-white p-1 text-sm shadow-xl ring-1 ring-stone-200">
                            <p class="truncate px-3 py-2 text-xs text-stone-600">{{ auth()->user()->email }}</p>
                            <a href="{{ route('profile.edit') }}" class="block rounded-lg px-3 py-2 hover:bg-stone-100" role="menuitem">Profil & keamanan</a>
                            <a href="{{ route('addresses.index') }}" class="block rounded-lg px-3 py-2 hover:bg-stone-100" role="menuitem">Buku alamat</a>
                            <a href="{{ route('me.bookmarks') }}" class="block rounded-lg px-3 py-2 hover:bg-stone-100" role="menuitem">Trip disimpan</a>
                            <a href="{{ route('me.following') }}" class="block rounded-lg px-3 py-2 hover:bg-stone-100" role="menuitem">Jastiper diikuti</a>
                            <a href="{{ route('me.cities') }}" class="block rounded-lg px-3 py-2 hover:bg-stone-100" role="menuitem">Langganan kota</a>
                            <a href="{{ route('chat.index') }}" class="block rounded-lg px-3 py-2 hover:bg-stone-100" role="menuitem">Chat & bantuan</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="block w-full rounded-lg px-3 py-2 text-left text-red-700 hover:bg-red-50" role="menuitem">Keluar</button>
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
        <div class="border-b border-stone-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 py-4 md:px-6">{{ $header }}</div>
        </div>
    @endisset

    <main id="konten" class="mx-auto max-w-6xl animate-fade-up px-4 pb-8 pt-4 md:px-6 md:pb-12 md:pt-6">
        {{ $slot }}
    </main>

    <footer class="mx-auto max-w-6xl px-4 pb-28 text-xs text-stone-600 md:px-6 md:pb-8">
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-stone-200 pt-4">
            <p>© {{ now('Asia/Jakarta')->year }} JastipKu · tanpa komisi, transfer langsung ke jastiper.</p>
            <nav class="flex gap-4" aria-label="Tautan legal">
                <a href="{{ route('legal.terms') }}" class="hover:text-teal-700 hover:underline">Syarat &amp; Ketentuan</a>
                <a href="{{ route('legal.privacy') }}" class="hover:text-teal-700 hover:underline">Kebijakan Privasi</a>
            </nav>
        </div>
    </footer>

    {{-- Bottom nav mobile (DESIGN.md §5.1) --}}
    <nav class="fixed inset-x-3 bottom-3 z-40 rounded-2xl border border-stone-200/70 bg-white/90 shadow-xl shadow-stone-900/10 backdrop-blur-xl md:hidden" aria-label="Navigasi bawah">
        <div class="relative grid grid-cols-4">
            @php
                $tabs = [
                    ['label' => 'Beranda', 'icon' => 'home', 'href' => url('/'), 'active' => request()->is('/')],
                    ['label' => 'Cari', 'icon' => 'magnifying-glass', 'href' => route('trips.index'), 'active' => request()->is('trips*')],
                    ['label' => 'Pesanan', 'icon' => 'receipt', 'href' => auth()->check() ? route('orders.index') : route('login'), 'active' => request()->is('orders*', 'dashboard', 'cart', 'checkout*')],
                    ['label' => 'Akun', 'icon' => 'user', 'href' => auth()->check() ? route('profile.edit') : route('login'), 'active' => request()->is('profile*')],
                ];
            @endphp
            @php($activeIndex = collect($tabs)->search(fn ($t) => $t['active']))
            @if ($activeIndex !== false)
                {{-- Pill aktif yang bergeser ke tab terpilih --}}
                <span aria-hidden="true" class="absolute inset-y-1.5 w-1/4 px-1.5 transition-all duration-300 ease-out" style="left: {{ $activeIndex * 25 }}%">
                    <span class="block h-full rounded-xl bg-gradient-to-br from-teal-50 to-violet-50 ring-1 ring-teal-700/10"></span>
                </span>
            @endif
            @foreach ($tabs as $tab)
                <a href="{{ $tab['href'] }}" @if ($tab['active']) aria-current="page" @endif
                    class="relative flex h-16 flex-col items-center justify-center gap-0.5 text-xs font-semibold transition-colors {{ $tab['active'] ? 'text-teal-700' : 'text-stone-600 hover:text-teal-700' }}">
                    <x-icon :name="$tab['icon']" class="size-6 transition-transform duration-200 {{ $tab['active'] ? 'scale-110' : '' }}" />
                    {{ $tab['label'] }}
                </a>
            @endforeach
        </div>
    </nav>

    <x-toast />
    @auth <x-report-modal /> @endauth
    @livewireScripts
    @stack('scripts')
</body>
</html>
