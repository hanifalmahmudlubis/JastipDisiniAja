<x-layouts.admin title="Moderasi">
    <header class="space-y-3">
        <h1 class="text-xl font-bold md:text-2xl">Moderasi konten</h1>
        <nav class="flex flex-wrap gap-2" aria-label="Jenis konten">
            @foreach (\App\Http\Controllers\Admin\ModerationController::TABS as $key => $label)
                <a href="{{ route('admin.moderation.index', ['tab' => $key]) }}" @if ($tab === $key) aria-current="page" @endif
                    class="rounded-full px-4 py-2 text-sm font-semibold transition-all {{ $tab === $key ? 'bg-gradient-to-r from-violet-700 to-fuchsia-700 text-white shadow-md' : 'bg-white text-stone-700 ring-1 ring-stone-200 hover:-translate-y-0.5' }}">{{ $label }}</a>
            @endforeach
        </nav>
    </header>

    <form method="GET" class="flex flex-wrap items-end gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <x-input name="q" label="Cari" :value="$q" wrapper-class="min-w-0 flex-1" />
        @if (in_array($tab, ['trips', 'reviews'], true))
            <label class="flex h-11 items-center gap-2 text-sm"><input type="checkbox" name="hidden" value="1" @checked(request()->boolean('hidden')) class="size-4 rounded border-stone-300 text-teal-700 focus:ring-teal-700"> Hanya yang disembunyikan</label>
        @endif
        <x-button>Cari</x-button>
    </form>

    @if ($items->isEmpty())
        <x-empty-state icon="shield-check" title="Tidak ada yang perlu ditinjau" description="Antrean ini kosong." />
    @else
        <ul class="stagger space-y-3">
            @foreach ($items as $item)
                <li class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 transition-all duration-200 hover:shadow-md">
                    @if (in_array($tab, ['held', 'products'], true))
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="text-sm">
                                <p class="font-semibold">{{ $item->name }} <x-status-badge :status="$item->status" /></p>
                                <p class="text-stone-600">{{ $item->category?->name }} · <a href="{{ route('trips.show', $item->trip_id) }}" class="text-teal-700 hover:underline" target="_blank">{{ $item->trip?->title }}</a> · {{ $item->trip?->seller?->name }}</p>
                                @if ($item->held_reason) <p class="mt-1 text-amber-700">{{ $item->held_reason }}</p> @endif
                                @if ($item->description) <p class="mt-1 line-clamp-2 text-stone-700">{{ $item->description }}</p> @endif
                            </div>
                            <div class="flex gap-2">
                                @if ($tab === 'held')
                                    <form method="POST" action="{{ route('admin.products.approve', $item) }}">@csrf<x-button size="sm">Setujui</x-button></form>
                                    <x-button type="button" variant="danger" size="sm" x-data x-on:click="$dispatch('open-modal', 'hide-product-{{ $item->id }}')">Sembunyikan</x-button>
                                @else
                                    <form method="POST" action="{{ route('admin.products.unhide', $item) }}">@csrf<x-button variant="secondary" size="sm">Tampilkan lagi</x-button></form>
                                @endif
                            </div>
                        </div>
                        @if ($tab === 'held')
                            <x-confirm-modal name="hide-product-{{ $item->id }}" title="Sembunyikan produk?" danger confirm-label="Sembunyikan" :action="route('admin.products.hide', $item)" reason-label="Alasan (dilihat penjual)">
                                Produk tidak tampil di katalog dan tidak bisa dipesan.
                            </x-confirm-modal>
                        @endif
                    @elseif ($tab === 'trips')
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="text-sm">
                                <p class="font-semibold"><a href="{{ route('trips.show', $item) }}" class="hover:underline" target="_blank">{{ $item->title }}</a> <x-status-badge :status="$item->status" /></p>
                                <p class="text-stone-600">{{ $item->seller?->name }} · {{ $item->destinationCity?->name }}</p>
                            </div>
                            @if ($item->status === \App\Enums\TripStatus::Hidden)
                                <form method="POST" action="{{ route('admin.trips.unhide', $item) }}">@csrf<x-button variant="secondary" size="sm">Tampilkan lagi</x-button></form>
                            @else
                                <x-button type="button" variant="danger" size="sm" x-data x-on:click="$dispatch('open-modal', 'hide-trip-{{ $item->id }}')">Sembunyikan</x-button>
                                <x-confirm-modal name="hide-trip-{{ $item->id }}" title="Sembunyikan trip?" danger confirm-label="Sembunyikan" :action="route('admin.trips.hide', $item)" reason-label="Alasan (dicatat di audit log)">
                                    Trip hilang dari katalog publik. Pesanan yang sudah ada tetap berjalan.
                                </x-confirm-modal>
                            @endif
                        </div>
                    @else
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="text-sm">
                                <p class="flex flex-wrap items-center gap-2">
                                    <x-rating-stars :value="$item->rating" />
                                    <span class="font-semibold">{{ $item->buyer?->name }}</span> → {{ $item->seller?->name }}
                                    @if ($item->is_hidden) <span class="rounded-full bg-stone-100 px-2 py-0.5 text-xs font-semibold text-stone-700">Disembunyikan</span> @endif
                                    @if ($item->open_reports_count) <span class="rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700">{{ $item->open_reports_count }} laporan</span> @endif
                                </p>
                                @if ($item->comment) <p class="mt-1 text-stone-700">{{ $item->comment }}</p> @endif
                                <p class="mt-1 text-xs text-stone-600">{{ \App\Support\Format::datetime($item->created_at) }}</p>
                            </div>
                            @if ($item->is_hidden)
                                <form method="POST" action="{{ route('admin.reviews.unhide', $item) }}">@csrf<x-button variant="secondary" size="sm">Tampilkan lagi</x-button></form>
                            @else
                                <x-button type="button" variant="danger" size="sm" x-data x-on:click="$dispatch('open-modal', 'hide-review-{{ $item->id }}')">Sembunyikan</x-button>
                                <x-confirm-modal name="hide-review-{{ $item->id }}" title="Sembunyikan ulasan?" danger confirm-label="Sembunyikan" :action="route('admin.reviews.hide', $item)" reason-label="Alasan (dicatat di audit log)">
                                    Ulasan tidak dihapus, hanya tidak tampil dan tidak dihitung di rating penjual.
                                </x-confirm-modal>
                            @endif
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
        {{ $items->links() }}
    @endif
</x-layouts.admin>
