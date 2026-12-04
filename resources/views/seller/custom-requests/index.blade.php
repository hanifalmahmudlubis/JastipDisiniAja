<x-layouts.seller title="Permintaan Barang">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold md:text-2xl">Permintaan barang</h1>
            <p class="text-sm text-stone-600">Barang di luar daftar yang diminta pembeli. Beri harga untuk langsung masuk keranjang mereka.</p>
        </div>
        <x-button :href="route('seller.custom-requests.index', $pendingOnly ? ['status' => 'all'] : [])" variant="ghost" size="sm">{{ $pendingOnly ? 'Lihat semua' : 'Hanya yang menunggu' }}</x-button>
    </header>

    @if ($requests->isEmpty())
        <x-empty-state icon="shopping-bag" title="Tidak ada permintaan" description="Permintaan baru dari pembeli akan muncul di sini." />
    @else
        <ul class="stagger space-y-3">
            @foreach ($requests as $item)
                <li class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200" x-data="{ quote: false }">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 text-sm">
                            <p class="font-semibold">{{ $item->name }} × {{ $item->qty }} <x-status-badge :status="$item->status" /></p>
                            <p class="text-stone-600">{{ $item->buyer?->name }} · {{ $item->trip?->title }} · {{ \App\Support\Format::datetime($item->created_at) }}</p>
                            @if ($item->description) <p class="mt-1 whitespace-pre-line text-stone-700">{{ $item->description }}</p> @endif
                            @if ($item->reference_url)
                                <a href="{{ $item->reference_url }}" target="_blank" rel="noopener noreferrer nofollow" class="mt-1 inline-block break-all text-teal-700 underline">{{ \Illuminate\Support\Str::limit($item->reference_url, 60) }}</a>
                            @endif
                        </div>
                        @if ($item->status === \App\Enums\CustomRequestStatus::Pending)
                            <div class="flex gap-2">
                                <x-button type="button" size="sm" x-on:click="quote = ! quote">Beri harga</x-button>
                                <x-button type="button" variant="ghost" size="sm" class="text-red-700" x-on:click="$dispatch('open-modal', 'tolak-cr-{{ $item->id }}')">Tolak</x-button>
                            </div>
                        @endif
                    </div>

                    @if ($item->status === \App\Enums\CustomRequestStatus::Pending)
                        <form method="POST" action="{{ route('seller.custom-requests.quote', $item) }}" x-show="quote" x-cloak x-transition
                            class="mt-4 grid gap-3 border-t border-stone-100 pt-4 sm:grid-cols-[1fr_1fr_1fr_auto] sm:items-end">
                            @csrf
                            <x-input name="estimated_price" id="price-{{ $item->id }}" type="number" min="1000" label="Harga per item (Rp)" required />
                            <x-input name="jastip_fee" id="fee-{{ $item->id }}" type="number" min="0" label="Fee jastip per item (Rp)" required />
                            <x-select name="category_id" id="cat-{{ $item->id }}" label="Kategori" :options="$categories->all()" required />
                            <x-button>Kirim harga</x-button>
                        </form>
                        <x-confirm-modal name="tolak-cr-{{ $item->id }}" title="Tolak permintaan?" danger confirm-label="Tolak" :action="route('seller.custom-requests.reject', $item)" reason-label="Alasan (dilihat pembeli)">
                            Pembeli mendapat notifikasi beserta alasannya.
                        </x-confirm-modal>
                    @endif
                </li>
            @endforeach
        </ul>
        {{ $requests->links() }}
    @endif
</x-layouts.seller>
