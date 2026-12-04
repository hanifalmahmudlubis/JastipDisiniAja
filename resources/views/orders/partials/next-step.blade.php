{{-- Kotak "Langkah berikutnya" untuk pembeli setelah pembayaran (DESIGN.md §5.4). --}}
@php
    use App\Enums\OrderStatus as S;
    use App\Enums\PaymentType as PT;
    use App\Enums\PaymentStatus as PS;
    $adjustment = $order->payments->where('type', PT::Adjustment)->where('status', PS::Waiting)->sortByDesc('id')->first();
    $refund = $order->payments->where('type', PT::Refund)->sortByDesc('id')->first();
@endphp

@if ($order->status === S::PriceAdjustment && $adjustment)
    <section class="overflow-hidden rounded-2xl bg-white shadow-lg ring-1 ring-amber-700/20 animate-fade-up">
        <div class="bg-gradient-to-r from-amber-400 to-orange-400 px-5 py-3 font-bold text-stone-900">Ada penyesuaian harga</div>
        <div class="space-y-4 p-5">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-xs text-stone-600"><tr><th class="py-1">Barang</th><th>Estimasi</th><th>Aktual</th><th>Selisih</th></tr></thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($order->items as $item)
                            @php($diff = ((int) $item->actual_price - $item->estimated_price) * $item->qty)
                            <tr class="{{ $item->status === \App\Enums\ItemStatus::Rejected ? 'opacity-50 line-through' : '' }}">
                                <td class="py-2">{{ $item->product_name_snapshot }} × {{ $item->qty }}</td>
                                <td><x-price :amount="$item->estimated_price" class="font-normal" /></td>
                                <td><x-price :amount="(int) $item->actual_price" class="font-normal" /></td>
                                <td class="{{ $diff > 0 ? 'text-rose-700' : 'text-green-700' }}"><x-price :amount="$diff" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($order->shipping_cost) <p class="text-sm">Ongkir: <x-price :amount="$order->shipping_cost" /></p> @endif
            <p class="text-base">Tagihan tambahan: <x-price :amount="$adjustment->amount" class="text-xl text-amber-800" /></p>

            @if ($adjustment->proof_path)
                <p class="rounded-xl bg-sky-50 p-3 text-sm text-sky-800">Bukti transfer tagihan tambahan terkirim. Menunggu verifikasi penjual.</p>
            @else
                <form method="POST" action="{{ route('orders.adjustment.pay', $order) }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <x-file-upload name="proof" label="Setuju & unggah bukti transfer selisih" accept="image/jpeg,image/png,application/pdf" required />
                    <x-button>Setujui & bayar selisih</x-button>
                </form>
                @php($risen = $order->items->filter(fn ($i) => $i->status === \App\Enums\ItemStatus::Active && $i->actual_price > $i->estimated_price))
                <div class="flex flex-wrap gap-2 border-t border-dashed border-stone-200 pt-3">
                    @if ($risen->isNotEmpty())
                        <x-button type="button" variant="secondary" x-data x-on:click="$dispatch('open-modal', 'tolak-item')">Tolak barang tertentu</x-button>
                    @endif
                    <x-button type="button" variant="ghost" class="text-red-700" x-data x-on:click="$dispatch('open-modal', 'tolak-semua')">Tolak semua & minta refund</x-button>
                </div>
                <x-confirm-modal name="tolak-item" title="Tolak barang yang naik harga" danger confirm-label="Tolak barang terpilih" :action="route('orders.adjustment.reject-items', $order)">
                    Dana barang yang ditolak akan dikembalikan penjual.
                    <x-slot:fields>
                        @foreach ($risen as $item)
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="item_ids[]" value="{{ $item->id }}" class="rounded text-red-700 focus:ring-red-700"> {{ $item->product_name_snapshot }}</label>
                        @endforeach
                    </x-slot:fields>
                </x-confirm-modal>
                <x-confirm-modal name="tolak-semua" title="Tolak seluruh tagihan?" danger confirm-label="Ya, minta refund penuh" :action="route('orders.adjustment.reject-all', $order)">
                    Pesanan dibatalkan dan penjual wajib mengembalikan seluruh dana yang sudah kamu bayar.
                </x-confirm-modal>
            @endif
        </div>
    </section>
@elseif ($order->status === S::Purchased)
    <section class="flex items-start gap-4 rounded-2xl bg-gradient-to-r from-sky-50 to-violet-50 p-5 ring-1 ring-sky-700/20 animate-fade-up">
        <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-sky-700 text-white animate-float [animation-duration:5s]"><x-icon name="shopping-bag" /></span>
        <div>
            <h2 class="font-bold">Barang sudah dibeli</h2>
            <p class="text-sm text-stone-600">Penjual sedang menyiapkan {{ $order->fulfillment_method === \App\Enums\FulfillmentMethod::Pickup ? 'pesanan untuk diambil' : 'pengiriman' }}.</p>
            @if ($refund && $refund->status === PS::Accepted && $refund->proof_path)
                <p class="mt-1 text-sm text-green-700">Selisih <x-price :amount="$refund->amount" /> sudah dikembalikan penjual.</p>
            @endif
        </div>
    </section>
@elseif ($order->status === S::ReadyForPickup && $pickupCode)
    <section class="overflow-hidden rounded-2xl bg-gradient-to-br from-violet-700 to-fuchsia-700 p-5 text-white shadow-xl animate-fade-up">
        <h2 class="font-bold">Pesanan siap diambil</h2>
        <p class="text-sm text-white/90">{{ $order->pickupPoint?->name }}, {{ $order->pickupPoint?->address }} · {{ $order->shipment?->pickup_schedule }} <x-map-link :point="$order->pickupPoint" class="text-white" /></p>
        <x-pickup-code :code="$pickupCode" class="mt-4 text-stone-900" />
    </section>
@elseif ($order->status === S::Shipped)
    <section class="space-y-3 rounded-2xl bg-white p-5 shadow-lg ring-1 ring-sky-700/20 animate-fade-up">
        <h2 class="font-bold">Pesanan dalam pengiriman</h2>
        <p class="text-sm">Kurir <span class="font-semibold">{{ $order->shipment?->courier }}</span> · resi <span class="font-mono font-semibold">{{ $order->shipment?->tracking_no }}</span></p>
        @if ($url = \App\Services\Shipping\ManualShippingProvider::trackingUrl($order->shipment?->courier, $order->shipment?->tracking_no))
            <a href="{{ $url }}" target="_blank" rel="noopener" class="inline-block text-sm font-semibold text-sky-700 underline">Lacak di situs kurir</a>
        @endif
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('orders.received', $order) }}">@csrf <x-button>Pesanan diterima</x-button></form>
            <x-button type="button" variant="ghost" class="text-red-700" x-data x-on:click="$dispatch('open-modal', 'komplain')">Ada masalah</x-button>
        </div>
    </section>
@elseif ($order->status === S::Delivered)
    <section class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-gradient-to-r from-amber-50 to-rose-50 p-5 ring-1 ring-amber-700/20 animate-fade-up">
        <div>
            <h2 class="font-bold">Barang sudah sampai 🎉</h2>
            <p class="text-sm text-stone-600">Bagaimana pengalamanmu? Ulasanmu membantu pembeli lain.</p>
        </div>
        <div class="flex gap-2">
            @if (! $order->review && Route::has('orders.review.create'))
                <x-button :href="route('orders.review.create', $order)" variant="accent">Beri ulasan</x-button>
            @endif
            <x-button type="button" variant="ghost" class="text-red-700" x-data x-on:click="$dispatch('open-modal', 'komplain')">Komplain</x-button>
        </div>
    </section>
@elseif ($order->status === S::RefundRequested)
    <section class="space-y-3 rounded-2xl bg-white p-5 shadow-lg ring-1 ring-amber-700/20 animate-fade-up">
        <h2 class="font-bold">Proses refund</h2>
        @if ($refund && $refund->proof_path && $refund->status === PS::Waiting)
            <p class="text-sm">Penjual sudah mentransfer balik <x-price :amount="$refund->amount" />. Cek rekeningmu.</p>
            <a href="{{ route('files.payment-proof', $refund) }}" target="_blank" rel="noopener" class="text-sm font-semibold text-sky-700 underline">Lihat bukti refund</a>
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('orders.refund.confirm', $order) }}">@csrf <x-button>Dana sudah diterima</x-button></form>
                <x-button type="button" variant="ghost" class="text-red-700" x-data x-on:click="$dispatch('open-modal', 'refund-belum')">Belum diterima</x-button>
            </div>
            <x-confirm-modal name="refund-belum" title="Dana refund belum masuk?" danger confirm-label="Buka sengketa" :action="route('orders.refund.dispute', $order)" reason-label="Jelaskan (mis. sudah dicek mutasi tanggal berapa)">
                Admin akan menengahi lewat chat sengketa.
            </x-confirm-modal>
        @else
            <p class="text-sm text-stone-600">Menunggu penjual mengembalikan dana dan mengunggah bukti.</p>
        @endif
    </section>
@endif

@if (in_array($order->status, [S::Shipped, S::Delivered], true))
    <x-confirm-modal name="komplain" title="Ada masalah dengan pesanan?" danger confirm-label="Kirim komplain" :action="route('orders.complain', $order)">
        Admin akan meninjau riwayat pesanan, bukti, dan chat.
        <x-slot:fields>
            <x-select name="reason" label="Masalahnya" :options="['not_as_described' => 'Barang tidak sesuai', 'not_received' => 'Barang tidak sampai', 'seller_unresponsive' => 'Penjual tidak merespons', 'other' => 'Lainnya']" required />
            <x-textarea name="description" label="Penjelasan" rows="3" required />
        </x-slot:fields>
    </x-confirm-modal>
@endif
