@props(['title' => null])
{{-- Layout admin (revisi 4 Des 2026): sidebar dikelompokkan + badge antrean, tampilan tenang. --}}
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
        <x-logo />
        <span class="ml-auto rounded-md bg-ink-900 px-2 py-0.5 text-xs font-semibold text-white">Admin</span>
    </header>

    <div x-show="drawer" x-cloak class="fixed inset-0 z-40 bg-ink-900/40 lg:hidden" x-on:click="drawer = false"></div>

    <aside class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col overflow-y-auto border-r border-ink-200 bg-white p-4 transition-transform duration-200 lg:translate-x-0"
        :class="drawer && 'translate-x-0'" x-on:keydown.escape.window="drawer = false" aria-label="Menu admin">
        <div class="mb-6 flex items-center justify-between">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2"><x-logo /><span class="rounded-md bg-ink-900 px-1.5 py-0.5 text-[10px] font-semibold text-white">Admin</span></a>
            <button type="button" x-on:click="drawer = false" class="grid size-11 place-items-center rounded-lg hover:bg-ink-100 lg:hidden">
                <x-icon name="x-mark" label="Tutup menu" />
            </button>
        </div>
        <nav class="flex-1 space-y-5">
            @foreach ($groups as $heading => $items)
                <div>
                    @if ($heading)
                        <p class="mb-1 px-3 text-xs font-semibold text-ink-500">{{ $heading }}</p>
                    @endif
                    <ul class="space-y-0.5">
                        @foreach ($items as $item)
                            @php($active = request()->is($item['pattern']))
                            <li>
                                <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                                    class="flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors {{ $active ? 'bg-ocean-50 text-ocean-800' : 'text-ink-700 hover:bg-ink-100' }}">
                                    <x-icon :name="$item['icon']" class="size-5 {{ $active ? 'text-ocean-700' : 'text-ink-500' }}" />
                                    <span class="flex-1">{{ $item['label'] }}</span>
                                    @if (! empty($item['badge']))
                                        <span class="rounded-full bg-sun-100 px-2 text-xs font-semibold text-sun-800">{{ $item['badge'] }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>
        <div class="mt-6 border-t border-ink-200 pt-4 text-sm">
            <p class="truncate px-3 text-xs text-ink-600">{{ auth()->user()->email }}</p>
            <a href="{{ route('chat.index') }}" class="mt-1 flex h-10 items-center gap-3 rounded-lg px-3 text-ink-700 hover:bg-ink-100"><x-icon name="chat" class="size-5 text-ink-500" /> Chat</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="flex h-10 w-full items-center gap-3 rounded-lg px-3 font-medium text-bloom-700 hover:bg-bloom-50">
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
