@props(['title' => null])
{{-- Layout admin: sidebar kiri (desktop) / drawer (mobile) — DESIGN.md §5.8. --}}
@php
    $menu = [
        ['label' => 'Dashboard', 'icon' => 'chart-bar', 'route' => 'admin.dashboard', 'pattern' => 'admin'],
        ['label' => 'Users', 'icon' => 'users', 'route' => 'admin.users.index', 'pattern' => 'admin/users*'],
        ['label' => 'Verifikasi Penjual', 'icon' => 'shield-check', 'route' => 'admin.seller-applications.index', 'pattern' => 'admin/seller-applications*'],
        ['label' => 'Pesanan', 'icon' => 'receipt', 'route' => 'admin.orders.index', 'pattern' => 'admin/orders*'],
        ['label' => 'Moderasi', 'icon' => 'exclamation-triangle', 'route' => 'admin.moderation.index', 'pattern' => 'admin/moderation*'],
        ['label' => 'Laporan', 'icon' => 'flag', 'route' => 'admin.reports.index', 'pattern' => 'admin/reports*'],
        ['label' => 'Dispute', 'icon' => 'exclamation-triangle', 'route' => 'admin.disputes.index', 'pattern' => 'admin/disputes*'],
        ['label' => 'Bantuan', 'icon' => 'inbox', 'route' => 'admin.support.index', 'pattern' => 'admin/support*'],
        ['label' => 'Master Data', 'icon' => 'adjustments', 'route' => 'admin.master.categories.index', 'pattern' => 'admin/master*'],
        ['label' => 'Integrasi', 'icon' => 'link', 'route' => 'admin.integrations', 'pattern' => 'admin/integrations*'],
        ['label' => 'Pengaturan', 'icon' => 'adjustments', 'route' => 'admin.settings.edit', 'pattern' => 'admin/settings*'],
        ['label' => 'Audit Log', 'icon' => 'receipt', 'route' => 'admin.audit-logs.index', 'pattern' => 'admin/*-logs*'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="min-h-screen bg-stone-50 font-sans text-stone-900 antialiased" x-data="{ drawer: false }">
    <header class="sticky top-0 z-40 flex h-14 items-center gap-3 border-b border-stone-200 bg-white px-4 lg:hidden">
        <button type="button" x-on:click="drawer = true" class="grid size-11 place-items-center rounded-lg hover:bg-stone-100">
            <x-icon name="bars-3" label="Buka menu admin" />
        </button>
        <x-logo />
        <span class="ml-auto rounded-full bg-stone-900 px-2 py-0.5 text-xs font-semibold text-white">Admin</span>
    </header>

    <div x-show="drawer" x-cloak class="fixed inset-0 z-40 bg-stone-900/50 lg:hidden" x-on:click="drawer = false"></div>

    <aside class="fixed inset-y-0 left-0 z-50 w-64 -translate-x-full overflow-y-auto border-r border-stone-200/70 bg-white/90 p-4 backdrop-blur-xl transition-transform duration-300 ease-out lg:translate-x-0"
        :class="drawer && 'translate-x-0'" x-on:keydown.escape.window="drawer = false" aria-label="Menu admin">
        <div class="mb-6 flex items-center justify-between">
            <a href="{{ route('admin.dashboard') }}"><x-logo /></a>
            <button type="button" x-on:click="drawer = false" class="grid size-11 place-items-center rounded-lg hover:bg-stone-100 lg:hidden">
                <x-icon name="x-mark" label="Tutup menu" />
            </button>
        </div>
        <nav>
            <ul class="space-y-1">
                @foreach ($menu as $item)
                    @php($active = request()->is($item['pattern']))
                    <li>
                        <a href="{{ Route::has($item['route']) ? route($item['route']) : '#' }}" @if ($active) aria-current="page" @endif
                            class="flex h-11 items-center gap-3 rounded-xl px-3 text-sm font-medium transition-all duration-200 {{ $active ? 'bg-gradient-to-r from-teal-700 to-cyan-700 text-white shadow-md shadow-teal-700/20' : 'text-stone-700 hover:translate-x-1 hover:bg-stone-100' }}">
                            <x-icon :name="$item['icon']" class="size-5" />
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
        <form method="POST" action="{{ route('logout') }}" class="mt-6 border-t border-stone-200 pt-4">
            @csrf
            <button class="flex h-11 w-full items-center gap-3 rounded-lg px-3 text-sm font-medium text-red-700 hover:bg-red-50">
                <x-icon name="logout" class="size-5" /> Keluar
            </button>
        </form>
    </aside>

    @include('partials.backdrop')
    <main id="konten" class="animate-fade-up px-4 py-6 lg:ml-64 lg:px-8">
        <div class="mx-auto max-w-6xl space-y-6">
            {{ $slot }}
        </div>
    </main>

    <x-toast />
    @livewireScripts
    @stack('scripts')
</body>
</html>
