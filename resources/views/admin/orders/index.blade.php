<x-layouts.admin title="Pesanan">
    <header>
        <h1 class="text-xl font-bold md:text-2xl">Pesanan</h1>
        <p class="text-sm text-stone-600">Cari pesanan untuk menangani sengketa, laporan, atau kode ambil terkunci.</p>
    </header>

    <form method="GET" class="grid gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 md:grid-cols-[1fr_220px_auto] md:items-end">
        <x-input name="code" label="Kode pesanan" :value="$filters['code'] ?? ''" placeholder="JST-..." />
        <x-select name="status" label="Status" placeholder="Semua status" :value="$filters['status'] ?? ''"
            :options="collect(\App\Enums\OrderStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()" />
        <x-button>Cari</x-button>
    </form>

    @if ($orders->isEmpty())
        <x-empty-state icon="receipt" title="Tidak ada pesanan" description="Coba kode atau status lain." />
    @else
        <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-stone-200">
            <table class="min-w-full text-sm">
                <thead class="border-b border-stone-200 text-left text-xs text-stone-600">
                    <tr><th class="px-4 py-3 font-semibold">Kode</th><th class="px-4 py-3 font-semibold">Pembeli → Penjual</th><th class="px-4 py-3 font-semibold">Status</th><th class="px-4 py-3 text-right font-semibold">Total</th><th class="px-4 py-3"><span class="sr-only">Aksi</span></th></tr>
                </thead>
                <tbody class="stagger divide-y divide-stone-100">
                    @foreach ($orders as $order)
                        <tr class="transition-colors hover:bg-teal-50/40">
                            <td class="px-4 py-3 font-mono font-semibold">{{ $order->code }}<span class="block font-sans text-xs font-normal text-stone-600">{{ \App\Support\Format::datetime($order->created_at) }}</span></td>
                            <td class="px-4 py-3">{{ $order->buyer?->name }} → {{ $order->seller?->name }}</td>
                            <td class="px-4 py-3"><x-status-badge :status="$order->status" /></td>
                            <td class="px-4 py-3 text-right"><x-price :amount="$order->grand_total" /></td>
                            <td class="px-4 py-3 text-right"><x-button :href="route('admin.orders.show', $order)" variant="secondary" size="sm">Detail</x-button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $orders->links() }}
    @endif
</x-layouts.admin>
