<x-app-layout title="Pesanan saya">
    <h1 class="text-xl font-bold md:text-2xl">Pesanan saya</h1>

    {{-- Tab dengan pill aktif --}}
    <nav class="-mx-4 mt-4 flex gap-2 overflow-x-auto px-4 pb-1" aria-label="Filter pesanan">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('orders.index', ['tab' => $key]) }}" @if ($tab === $key) aria-current="page" @endif
                class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition-all duration-200 {{ $tab === $key ? 'bg-ocean-700 text-white ' : 'bg-white text-ink-700 ring-1 ring-ink-200 ' }}">
                {{ $label }}
            </a>
        @endforeach
    </nav>

    @if ($orders->isEmpty())
        <x-empty-state icon="receipt" title="Belum ada pesanan di sini" class="mt-6"
            description="Cari trip ke kota tujuanmu dan titip barang sebelum order ditutup."
            action-label="Cari trip" :action-href="route('trips.index')" />
    @else
        <ul class="mt-6 space-y-3 ">
            @foreach ($orders as $order)
                <li>
                    <a href="{{ route('orders.show', $order) }}" class="block rounded-xl bg-white p-4 border border-ink-200 transition hover: hover:ring-ocean-700/30">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-mono text-sm font-semibold text-ink-700">{{ $order->code }}</p>
                            <x-status-badge :status="$order->status" />
                        </div>
                        <p class="mt-1 font-semibold">{{ $order->trip->title }}</p>
                        <p class="text-sm text-ink-600">{{ $order->seller->sellerProfile?->shop_name }} · {{ $order->items->sum('qty') }} barang</p>
                        <div class="mt-2 flex items-center justify-between text-sm">
                            <span class="text-ink-600">{{ \App\Support\Format::date($order->created_at) }}</span>
                            <x-price :amount="$order->grand_total" class="text-ocean-700" />
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
</x-app-layout>
