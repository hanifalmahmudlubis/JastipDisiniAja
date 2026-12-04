<x-layouts.admin :title="'Pesanan '.$order->code">
    <a href="{{ route('admin.orders.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-teal-700"><x-icon name="arrow-left" class="size-4" /> Semua pesanan</a>

    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-mono text-xl font-bold md:text-2xl">{{ $order->code }}</h1>
            <p class="text-sm text-stone-600">
                <a href="{{ route('admin.users.show', $order->buyer_id) }}" class="font-semibold text-teal-700 hover:underline">{{ $order->buyer?->name }}</a> membeli dari
                <a href="{{ route('admin.users.show', $order->seller_id) }}" class="font-semibold text-teal-700 hover:underline">{{ $order->seller?->name }}</a> · {{ $order->trip?->title }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            @if ($order->dispute)
                <x-button :href="route('admin.disputes.show', $order->dispute)" variant="accent" size="sm">Lihat sengketa</x-button>
            @endif
            <x-status-badge :status="$order->status" class="text-sm" />
        </div>
    </header>

    @if ($order->status === \App\Enums\OrderStatus::ReadyForPickup && $order->shipment)
        <section class="flex flex-wrap items-center justify-between gap-3 rounded-2xl p-5 shadow-sm ring-1 {{ $order->shipment->pickup_locked_at ? 'bg-red-50 ring-red-700/20' : 'bg-white ring-stone-200' }}">
            <div class="text-sm">
                <h2 class="font-bold">Kode ambil</h2>
                <p>{{ $order->shipment->pickup_code_attempts }} kali salah input.
                    @if ($order->shipment->pickup_locked_at) <span class="font-semibold text-red-700">Terkunci sejak {{ \App\Support\Format::datetime($order->shipment->pickup_locked_at) }}.</span> @endif
                </p>
            </div>
            <x-button type="button" variant="secondary" size="sm" x-data x-on:click="$dispatch('open-modal', 'reset-kode')">Buat kode baru</x-button>
        </section>
        <x-confirm-modal name="reset-kode" title="Buat kode ambil baru?" :action="route('admin.orders.pickup-reset', $order)" confirm-label="Buat kode baru" reason-label="Alasan (dicatat di audit log)">
            Pastikan sudah mengonfirmasi pembeli & penjual lewat chat. Kode lama langsung tidak berlaku.
        </x-confirm-modal>
    @endif

    @include('admin.orders._detail')
</x-layouts.admin>
