@php($status = $trip->status)
<x-layouts.seller :title="$trip->title">
    <a href="{{ route('seller.trips.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-teal-700">
        <x-icon name="arrow-left" class="size-4" /> Semua trip
    </a>

    <header class="space-y-2">
        <div class="flex flex-wrap items-center gap-2">
            <h1 class="text-xl font-bold md:text-2xl">{{ $trip->title }}</h1>
            <x-status-badge :status="$status" />
        </div>
        <p class="text-sm text-stone-600">
            {{ $trip->originCity->name }} → {{ $trip->destinationCity->name }} ·
            berangkat {{ \App\Support\Format::date($trip->depart_date) }}, tutup order {{ \App\Support\Format::datetime($trip->close_order_at) }}
        </p>
        @if ($status === \App\Enums\TripStatus::Cancelled)
            <p class="text-sm text-red-700">Dibatalkan: {{ $trip->cancel_reason }}</p>
        @endif
    </header>

    {{-- Aksi sesuai status (desain §5.7) --}}
    <div class="flex flex-wrap gap-2">
        @if (! in_array($status, [\App\Enums\TripStatus::Cancelled, \App\Enums\TripStatus::Finished, \App\Enums\TripStatus::Hidden], true))
            <x-button :href="route('seller.trips.edit', $trip)" variant="secondary">Ubah trip</x-button>
        @endif
        @if ($status === \App\Enums\TripStatus::Draft)
            <form method="POST" action="{{ route('seller.trips.publish', $trip) }}">@csrf <x-button>Publikasikan</x-button></form>
        @endif
        @if ($status === \App\Enums\TripStatus::Open)
            <form method="POST" action="{{ route('seller.trips.close', $trip) }}">@csrf <x-button variant="secondary">Tutup order</x-button></form>
        @endif
        @if (in_array($status, [\App\Enums\TripStatus::Open, \App\Enums\TripStatus::Closed], true))
            <form method="POST" action="{{ route('seller.trips.status', $trip) }}">@csrf <input type="hidden" name="status" value="shopping"><x-button variant="secondary">Mulai belanja</x-button></form>
        @endif
        @if ($status === \App\Enums\TripStatus::Shopping)
            <form method="POST" action="{{ route('seller.trips.status', $trip) }}">@csrf <input type="hidden" name="status" value="delivering"><x-button variant="secondary">Barang dalam pengiriman</x-button></form>
        @endif
        @if ($status === \App\Enums\TripStatus::Closed)
            <x-button type="button" variant="ghost" x-data x-on:click="$dispatch('open-modal', 'buka-lagi')">Buka order lagi</x-button>
        @endif
        @if (in_array($status, [\App\Enums\TripStatus::Draft, \App\Enums\TripStatus::Open, \App\Enums\TripStatus::Closed], true))
            <x-button type="button" variant="ghost" class="text-red-700" x-data x-on:click="$dispatch('open-modal', 'batal-trip')">Batalkan trip</x-button>
        @endif
        @if (! $hasOrders && $status === \App\Enums\TripStatus::Draft)
            <x-button type="button" variant="ghost" class="text-red-700" x-data x-on:click="$dispatch('open-modal', 'hapus-trip')">Hapus</x-button>
        @endif
    </div>

    <section class="space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold">Produk ({{ $trip->products->count() }})</h2>
            @if (in_array($status, [\App\Enums\TripStatus::Draft, \App\Enums\TripStatus::Open], true))
                <x-button :href="route('seller.trips.products.create', $trip)" size="sm"><x-icon name="plus" class="size-4" /> Tambah produk</x-button>
            @endif
        </div>
        @if ($trip->products->isEmpty())
            <x-empty-state icon="shopping-bag" title="Belum ada produk" description="Trip butuh minimal satu produk sebelum dipublikasikan." />
        @else
            <ul class="divide-y divide-stone-100 rounded-xl bg-white shadow-sm ring-1 ring-stone-200">
                @foreach ($trip->products as $product)
                    <li class="flex items-center gap-3 p-3">
                        @if ($image = $product->images->first())
                            <img src="{{ Storage::disk('public')->url($image->path) }}" alt="{{ $product->name }}" class="size-14 rounded-lg object-cover">
                        @else
                            <span class="grid size-14 place-items-center rounded-lg bg-stone-100 text-stone-600"><x-icon name="shopping-bag" class="size-6" /></span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium">{{ $product->name }}</p>
                            <p class="text-sm text-stone-600"><x-price :amount="$product->estimated_price" class="font-semibold" /> + fee <x-price :amount="$product->jastip_fee" class="font-semibold" /> · sisa {{ $product->remainingQuota() }}/{{ $product->quota }}</p>
                            @if ($product->held_reason && $product->status === \App\Enums\ProductStatus::Held)
                                <p class="text-xs text-amber-700">{{ $product->held_reason }}</p>
                            @endif
                        </div>
                        <x-status-badge :status="$product->status" />
                        <x-button :href="route('seller.trips.products.edit', [$trip, $product])" variant="ghost" size="sm">Ubah</x-button>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <x-confirm-modal name="batal-trip" title="Batalkan trip ini?" danger confirm-label="Batalkan trip"
        :action="route('seller.trips.cancel', $trip)" reason-label="Alasan pembatalan (dilihat pembeli)">
        Pesanan yang sudah dibayar akan masuk proses refund.
    </x-confirm-modal>
    <x-confirm-modal name="hapus-trip" title="Hapus trip?" danger confirm-label="Hapus" method="DELETE"
        :action="route('seller.trips.destroy', $trip)">
        Trip dan produknya akan dihapus.
    </x-confirm-modal>
    <x-confirm-modal name="buka-lagi" title="Buka order lagi" confirm-label="Buka order" :action="route('seller.trips.reopen', $trip)">
        Tentukan waktu tutup order yang baru.
        <x-slot:fields>
            <x-input name="close_order_at" id="reopen_close_order_at" type="datetime-local" label="Tutup order baru (WIB)" required />
        </x-slot:fields>
    </x-confirm-modal>
</x-layouts.seller>
