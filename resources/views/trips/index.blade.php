<x-app-layout title="Cari trip">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold md:text-2xl">Cari trip jastip</h1>
            <p class="text-sm text-stone-600">{{ $trips->total() }} trip sedang buka</p>
        </div>
    </div>

    <div class="mt-4 lg:grid lg:grid-cols-[16rem_1fr] lg:gap-8"
        x-data="{ filters: false, desktop: window.matchMedia('(min-width: 1024px)').matches }"
        x-init="window.matchMedia('(min-width: 1024px)').addEventListener('change', e => { desktop = e.matches; if (desktop) filters = false })">
        <button type="button" x-ref="filterButton" x-on:click="filters = true"
            :aria-expanded="filters.toString()" aria-controls="filter-trip"
            class="mb-4 inline-flex h-11 items-center gap-2 rounded-xl bg-white px-4 text-sm font-semibold shadow-sm ring-1 ring-stone-200 transition hover:-translate-y-0.5 lg:hidden">
            <x-icon name="adjustments" class="size-5 text-teal-700" /> Filter & urutkan
        </button>

        {{-- Filter: sidebar (desktop) / dialog geser dari kiri (mobile) — fokus terjebak & kembali ke tombol --}}
        <div x-show="filters" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-stone-900/40 backdrop-blur-sm lg:hidden" x-on:click="filters = false"></div>
        <aside id="filter-trip" :class="filters ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            :role="desktop ? null : 'dialog'" :aria-modal="desktop ? null : 'true'" role="dialog"
            :inert="!desktop && !filters"
            x-trap.noscroll="filters && !desktop"
            x-effect="if (!filters && !desktop && document.activeElement && $el.contains(document.activeElement)) $refs.filterButton.focus()"
            class="fixed inset-y-0 left-0 z-50 w-80 max-w-[85vw] -translate-x-full overflow-y-auto bg-white p-5 shadow-xl transition-transform duration-300 ease-out lg:static lg:z-auto lg:w-auto lg:max-w-none lg:translate-x-0 lg:rounded-2xl lg:shadow-sm lg:ring-1 lg:ring-stone-200"
            x-on:keydown.escape.window="if (filters) { filters = false; $refs.filterButton.focus() }" aria-label="Filter trip">
            <form method="GET" action="{{ route('trips.index') }}" class="space-y-4">
                <div class="flex items-center justify-between lg:hidden">
                    <p class="font-bold">Filter</p>
                    <button type="button" x-on:click="filters = false; $refs.filterButton.focus()" class="grid size-11 place-items-center rounded-lg hover:bg-stone-100"><x-icon name="x-mark" label="Tutup filter" /></button>
                </div>
                <x-input name="q" type="search" label="Kata kunci" :value="$filters['q'] ?? ''" placeholder="Brownies, sepatu, FO…" />
                <x-select name="city" label="Kota tujuan" :options="$cities" :value="$filters['city'] ?? ''" placeholder="Semua kota" />
                <x-input name="date" type="date" label="Tanggal di kota tujuan" :value="$filters['date'] ?? ''" />
                <x-select name="category" label="Kategori" :options="$categories" :value="$filters['category'] ?? ''" placeholder="Semua kategori" />
                <x-select name="sort" label="Urutkan" :options="$sorts" :value="$filters['sort'] ?? 'closing'" />
                <div class="flex gap-2">
                    <x-button class="flex-1">Terapkan</x-button>
                    <x-button :href="route('trips.index')" variant="ghost">Reset</x-button>
                </div>
            </form>
        </aside>

        <div>
            @if ($trips->isEmpty())
                <x-empty-state icon="magnifying-glass" title="Belum ada trip yang cocok"
                    description="Coba ganti kota atau tanggal. Kamu juga bisa berlangganan kota tujuan supaya dapat kabar saat ada trip baru."
                    action-label="Lihat semua trip" :action-href="route('trips.index')" />
            @else
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 stagger">
                    @foreach ($trips as $trip)
                        <x-trip-card :trip="$trip" />
                    @endforeach
                </div>
                <div class="mt-6">{{ $trips->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
