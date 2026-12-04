<x-app-layout title="Pesanan saya">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-xl font-bold md:text-2xl">Pesanan saya</h1>
        <x-button :href="route('custom-requests.index')" variant="ghost" size="sm"><x-icon name="shopping-bag" class="size-4" /> Permintaan barang</x-button>
    </div>

    {{-- Tab dengan pill aktif --}}
    <nav class="-mx-4 mt-4 flex gap-2 overflow-x-auto px-4 pb-1" aria-label="Filter pesanan">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('orders.index', ['tab' => $key]) }}" @if ($tab === $key) aria-current="page" @endif
                class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition-all duration-200 {{ $tab === $key ? 'bg-gradient-to-r from-teal-700 to-cyan-700 text-white shadow-md' : 'bg-white text-stone-700 ring-1 ring-stone-200 hover:-translate-y-0.5' }}">
                {{ $label }}
            </a>
        @endforeach
    </nav>

    @if ($orders->isEmpty())
        <x-empty-state icon="receipt" title="Belum ada pesanan di sini" class="mt-6"
            description="Cari trip ke kota tujuanmu dan titip barang sebelum order ditutup."
            action-label="Cari trip" :action-href="route('trips.index')" />
    @else
        <ul class="mt-6 space-y-3 stagger">
            @foreach ($orders as $order)
                <li>
                    <a href="{{ route('orders.show', $order) }}" class="block rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 transition hover:-translate-y-0.5 hover:shadow-md hover:ring-teal-700/30">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-mono text-sm font-semibold text-stone-700">{{ $order->code }}</p>
                            <x-status-badge :status="$order->status" />
                        </div>
                        <p class="mt-1 font-semibold">{{ $order->trip->title }}</p>
                        <p class="text-sm text-stone-600">{{ $order->seller->sellerProfile?->shop_name }} · {{ $order->items->sum('qty') }} barang</p>
                        <div class="mt-2 flex items-center justify-between text-sm">
                            <span class="text-stone-600">{{ \App\Support\Format::date($order->created_at) }}</span>
                            <x-price :amount="$order->grand_total" class="text-teal-700" />
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
</x-app-layout>
