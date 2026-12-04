<x-app-layout title="Permintaan Barang">
    <header class="mb-4">
        <h1 class="text-xl font-bold md:text-2xl">Permintaan barang</h1>
        <p class="text-sm text-stone-600">Barang di luar daftar yang kamu minta ke jastiper. Yang diterima otomatis masuk keranjang.</p>
    </header>

    @if ($requests->isEmpty())
        <x-empty-state icon="shopping-bag" title="Belum ada permintaan" description="Buka halaman trip yang masih open, lalu pilih &quot;Minta barang lain&quot;." action-label="Cari trip" :action-href="route('trips.index')" />
    @else
        <ul class="stagger space-y-3">
            @foreach ($requests as $item)
                <li class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 transition-all duration-200 hover:shadow-md">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 text-sm">
                            <p class="font-semibold">{{ $item->name }} × {{ $item->qty }}</p>
                            <p class="text-stone-600"><a href="{{ route('trips.show', $item->trip_id) }}" class="text-teal-700 hover:underline">{{ $item->trip?->title }}</a> · {{ $item->trip?->seller?->name }}</p>
                            @if ($item->status === \App\Enums\CustomRequestStatus::Accepted)
                                <p class="mt-1">Harga <x-price :amount="$item->quoted_price" /> + fee <x-price :amount="$item->quoted_fee" class="text-violet-700" /> per item</p>
                            @elseif ($item->rejection_reason)
                                <p class="mt-1 text-red-700">{{ $item->rejection_reason }}</p>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            <x-status-badge :status="$item->status" />
                            @if ($item->status === \App\Enums\CustomRequestStatus::Pending)
                                <form method="POST" action="{{ route('custom-requests.cancel', $item) }}">@csrf<x-button variant="ghost" size="sm">Batalkan</x-button></form>
                            @elseif ($item->status === \App\Enums\CustomRequestStatus::Accepted)
                                <x-button :href="route('cart')" size="sm">Ke keranjang</x-button>
                            @endif
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $requests->links() }}</div>
    @endif
</x-app-layout>
