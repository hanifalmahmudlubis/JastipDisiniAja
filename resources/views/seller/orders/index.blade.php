<x-layouts.seller title="Pesanan masuk">
    <header>
        <h1 class="text-xl font-bold md:text-2xl">Pesanan masuk</h1>
        <p class="text-sm text-stone-600">Verifikasi pembayaran, belanjakan, lalu kirim atau siapkan untuk diambil.</p>
    </header>

    <form method="GET" class="flex flex-wrap gap-2" role="search">
        <label for="q" class="sr-only">Cari kode pesanan</label>
        <input id="q" name="q" value="{{ $search }}" placeholder="Cari kode JT-…" class="h-11 flex-1 rounded-xl border-stone-200 focus:border-teal-700 focus:ring-teal-700">
        @if ($status) <input type="hidden" name="status" value="{{ $status->value }}"> @endif
        <x-button>Cari</x-button>
    </form>

    <nav class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1" aria-label="Filter status">
        <a href="{{ route('seller.orders.index') }}" class="shrink-0 rounded-full px-3 py-1.5 text-sm font-semibold transition {{ ! $status ? 'bg-gradient-to-r from-teal-700 to-cyan-700 text-white' : 'bg-white ring-1 ring-stone-200 hover:-translate-y-0.5' }}">Semua</a>
        @foreach (\App\Enums\OrderStatus::cases() as $case)
            @continue(! ($counts[$case->value] ?? 0))
            <a href="{{ route('seller.orders.index', ['status' => $case->value]) }}"
                class="shrink-0 rounded-full px-3 py-1.5 text-sm font-semibold transition {{ $status === $case ? 'bg-gradient-to-r from-teal-700 to-cyan-700 text-white' : 'bg-white ring-1 ring-stone-200 hover:-translate-y-0.5' }}">
                {{ $case->label() }} <span class="ml-1 rounded-full bg-black/10 px-1.5 text-xs">{{ $counts[$case->value] }}</span>
            </a>
        @endforeach
    </nav>

    @if ($orders->isEmpty())
        <x-empty-state icon="receipt" title="Belum ada pesanan" description="Pesanan dari pembeli akan muncul di sini setelah trip dipublikasikan." />
    @else
        <ul class="space-y-3">
            @foreach ($orders as $order)
                <li>
                    <a href="{{ route('seller.orders.show', $order) }}" class="flex flex-wrap items-center gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 transition hover:-translate-y-0.5 hover:shadow-md">
                        <div class="min-w-0 flex-1">
                            <p class="font-mono text-sm font-semibold">{{ $order->code }}</p>
                            <p class="truncate text-sm text-stone-600">{{ $order->buyer->name }} · {{ $order->trip->title }} · {{ $order->items->sum('qty') }} barang</p>
                        </div>
                        <x-price :amount="$order->grand_total" />
                        <x-status-badge :status="$order->status" />
                    </a>
                </li>
            @endforeach
        </ul>
        {{ $orders->links() }}
    @endif
</x-layouts.seller>
