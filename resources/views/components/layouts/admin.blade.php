@props(['title' => null])
{{-- Layout admin (revisi 8 "Etalase"): sidebar gelap dikelompokkan + badge antrean, konten terang. --}}
@php
    $badge = [
        'verify' => \App\Models\SellerProfile::query()->where('verification_status', \App\Enums\VerificationStatus::Pending)->count(),
        'reports' => \App\Models\Report::query()->whereIn('status', [\App\Enums\ReportStatus::Open, \App\Enums\ReportStatus::Reviewing])->count(),
        'disputes' => \App\Models\Dispute::query()->where('status', '!=', \App\Enums\DisputeStatus::Decided)->count(),
        'held' => \App\Models\Product::query()->where('status', \App\Enums\ProductStatus::Held)->count(),
    ];
    $groups = [
        '' => [
            ['label' => 'Dashboard', 'icon' => 'chart-bar', 'route' => 'admin.dashboard', 'pattern' => 'admin'],
        ],
        'Perlu ditangani' => [
            ['label' => 'Verifikasi Penjual', 'icon' => 'shield-check', 'route' => 'admin.seller-applications.index', 'pattern' => 'admin/seller-applications*', 'badge' => $badge['verify']],
            ['label' => 'Laporan', 'icon' => 'flag', 'route' => 'admin.reports.index', 'pattern' => 'admin/reports*', 'badge' => $badge['reports']],
            ['label' => 'Sengketa', 'icon' => 'exclamation-triangle', 'route' => 'admin.disputes.index', 'pattern' => 'admin/disputes*', 'badge' => $badge['disputes']],
            ['label' => 'Moderasi', 'icon' => 'shield-check', 'route' => 'admin.moderation.index', 'pattern' => 'admin/moderation*', 'badge' => $badge['held']],
            ['label' => 'Bantuan', 'icon' => 'inbox', 'route' => 'admin.support.index', 'pattern' => 'admin/support*'],
        ],
        'Data' => [
            ['label' => 'Users', 'icon' => 'users', 'route' => 'admin.users.index', 'pattern' => 'admin/users*'],
            ['label' => 'Pesanan', 'icon' => 'receipt', 'route' => 'admin.orders.index', 'pattern' => 'admin/orders*'],
            ['label' => 'Banner Beranda', 'icon' => 'home', 'route' => 'admin.banners.index', 'pattern' => 'admin/banners*'],
            ['label' => 'Master Data', 'icon' => 'adjustments', 'route' => 'admin.master.categories.index', 'pattern' => 'admin/master*'],
        ],
        'Sistem' => [
            ['label' => 'Pengaturan', 'icon' => 'adjustments', 'route' => 'admin.settings.edit', 'pattern' => 'admin/settings*'],
            ['label' => 'Log', 'icon' => 'receipt', 'route' => 'admin.audit-logs.index', 'pattern' => 'admin/*-logs*'],
            ['label' => 'Integrasi', 'icon' => 'link', 'route' => 'admin.integrations', 'pattern' => 'admin/integrations*'],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="min-h-screen bg-ink-50 font-sans text-ink-900 antialiased" x-data="{ drawer: false }">
    <header class="sticky top-0 z-40 flex h-14 items-center gap-3 border-b border-ink-200 bg-white px-4 lg:hidden">
        <button type="button" x-on:click="drawer = true" class="grid size-11 place-items-center rounded-lg hover:bg-ink-100">
            <x-icon name="bars-3" label="Buka menu admin" />
        </button>
        <x-logo class="text-lg" />
        <span class="ml-auto text-[0.65rem] font-medium tracking-[0.3em] text-coral-700">ADMIN</span>
    </header>

    <div x-show="drawer" x-cloak class="fixed inset-0 z-40 bg-ocean-900/50 lg:hidden" x-on:click="drawer = false"></div>

    <aside class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col overflow-y-auto bg-ocean-900 p-4 text-ink-300 transition-transform duration-200 lg:translate-x-0"
        :class="drawer && 'translate-x-0'" x-on:keydown.escape.window="drawer = false" aria-label="Menu admin">
        <div class="mb-8 flex items-center justify-between">
            <a href="{{ route('admin.dashboard') }}" class="block">
                <x-logo class="text-lg text-white" />
                <span class="mt-1 block text-[0.62rem] font-medium tracking-[0.3em] text-coral-400">ADMIN</span>
            </a>
            <button type="button" x-on:click="drawer = false" class="grid size-11 place-items-center rounded-lg text-white hover:bg-white/10 lg:hidden">
                <x-icon name="x-mark" label="Tutup menu" />
            </button>
        </div>
        <nav class="flex-1 space-y-6">
            @foreach ($groups as $heading => $items)
                <div>
                    @if ($heading)
                        <p class="mb-1.5 px-3 text-xs font-medium text-ink-400">{{ $heading }}</p>
                    @endif
                    <ul class="space-y-0.5">
                        @foreach ($items as $item)
                            @php($active = request()->is($item['pattern']))
                            <li>
                                <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                                    class="flex h-10 items-center gap-3 rounded-lg border-l-2 px-3 text-sm font-medium transition-colors {{ $active ? 'border-coral-500 bg-white/10 text-white' : 'border-transparent text-ink-300 hover:bg-white/5 hover:text-white' }}">
                                    <x-icon :name="$item['icon']" class="size-5 {{ $active ? 'text-coral-400' : 'text-ink-400' }}" />
                                    <span class="flex-1">{{ $item['label'] }}</span>
                                    @if (! empty($item['badge']))
                                        <span class="rounded-full bg-coral-500 px-2 text-xs font-bold text-ink-900">{{ $item['badge'] }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>
        <div class="mt-6 border-t border-white/10 pt-4 text-sm">
            <p class="truncate px-3 text-xs text-ink-400">{{ auth()->user()->email }}</p>
            <a href="{{ route('chat.index') }}" class="mt-1 flex h-10 items-center gap-3 rounded-lg px-3 text-ink-300 transition-colors hover:bg-white/5 hover:text-white"><x-icon name="chat" class="size-5 text-ink-400" /> Chat</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="flex h-10 w-full items-center gap-3 rounded-lg px-3 font-medium text-bloom-300 transition-colors hover:bg-white/5">
                    <x-icon name="logout" class="size-5" /> Keluar
                </button>
            </form>
        </div>
    </aside>

    <main id="konten" class="px-4 py-6 lg:ml-64 lg:px-8">
        <div class="mx-auto max-w-6xl space-y-6">
            {{ $slot }}
        </div>
    </main>

    <x-toast />
    @livewireScripts
    @stack('scripts')
</body>
</html>
