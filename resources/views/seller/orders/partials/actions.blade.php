{{-- Aksi penjual per status setelah pembayaran (PRD §5.7, §5.7a; desain §5.4). --}}
@php
    use App\Enums\OrderStatus as S;
    use App\Enums\PaymentType as PT;
    use App\Enums\PaymentStatus as PS;
    $isPickup = $order->fulfillment_method === \App\Enums\FulfillmentMethod::Pickup;
    $adjustment = $order->payments->where('type', PT::Adjustment)->where('status', PS::Waiting)->sortByDesc('id')->first();
    $pendingRefund = $order->payments->where('type', PT::Refund)->where('status', PS::Waiting)->sortByDesc('id')->first();
@endphp

@if ($order->status === S::Paid)
    <section class="overflow-hidden rounded-2xl bg-white shadow-lg ring-1 ring-teal-700/20 animate-fade-up">
        <div class="bg-gradient-to-r from-teal-700 to-cyan-700 px-5 py-3 font-bold text-white">Sudah belanja? Unggah struk & harga aktual</div>
        <form method="POST" action="{{ route('seller.orders.purchase', $order) }}" enctype="multipart/form-data" class="space-y-4 p-5" novalidate>
            @csrf
            @foreach ($order->items as $item)
                <div class="grid items-end gap-2 sm:grid-cols-[1fr_12rem]">
                    <p class="text-sm"><span class="font-semibold">{{ $item->product_name_snapshot }}</span> × {{ $item->qty }}
                        <span class="block text-xs text-stone-600">estimasi <x-price :amount="$item->estimated_price" class="font-normal" /> /unit</span></p>
                    <x-input name="actual_prices[{{ $item->id }}]" id="actual-{{ $item->id }}" type="number" min="0" step="500" inputmode="numeric"
                        label="Harga aktual /unit (Rp)" :value="$item->estimated_price" required />
                </div>
            @endforeach
            @unless ($isPickup)
                <x-input name="shipping_cost" type="number" min="0" step="500" label="Ongkir (Rp)" hint="Ditagihkan ke pembeli sebagai tagihan tambahan." required />
            @endunless
            <x-file-upload name="receipts[]" label="Foto struk/nota" multiple required accept="image/jpeg,image/png,image/webp,application/pdf" />
            <x-button>Simpan & kabari pembeli</x-button>
        </form>
    </section>
@elseif ($order->status === S::PriceAdjustment && $adjustment)
    <section class="space-y-3 rounded-2xl bg-white p-5 shadow-lg ring-1 ring-amber-700/20 animate-fade-up">
        <h2 class="font-bold">Menunggu pembeli: tagihan tambahan <x-price :amount="$adjustment->amount" /></h2>
        @if ($adjustment->proof_path)
            <a href="{{ route('files.payment-proof', $adjustment) }}" target="_blank" rel="noopener" class="text-sm font-semibold text-sky-700 underline">Lihat bukti transfer selisih</a>
            <form method="POST" action="{{ route('seller.orders.adjustment.verify', $order) }}">@csrf <x-button>Terima pembayaran selisih</x-button></form>
        @else
            <p class="text-sm text-stone-600">Pembeli bisa setuju, menolak sebagian barang, atau menolak semua.</p>
        @endif
    </section>
@elseif ($order->status === S::Purchased)
    <section class="space-y-4 rounded-2xl bg-white p-5 shadow-lg ring-1 ring-sky-700/20 animate-fade-up">
        @if ($pendingRefund)
            <div class="space-y-3 rounded-xl bg-amber-50 p-4">
                <p class="text-sm font-semibold text-amber-800">Harga lebih murah: kembalikan <x-price :amount="$pendingRefund->amount" /> ke pembeli dulu.</p>
                <form method="POST" action="{{ route('seller.orders.refund-proof', $order) }}" enctype="multipart/form-data" class="space-y-2">
                    @csrf
                    <x-file-upload name="proof" label="Bukti transfer refund selisih" accept="image/jpeg,image/png,application/pdf" required />
                    <x-button size="sm">Unggah bukti refund</x-button>
                </form>
            </div>
        @elseif ($isPickup)
            <form method="POST" action="{{ route('seller.orders.ready', $order) }}" class="space-y-3">
                @csrf
                <h2 class="font-bold">Siapkan untuk diambil</h2>
                <x-input name="pickup_schedule" label="Jadwal bisa diambil" placeholder="Sabtu 7 Des, 10.00–15.00" required />
                <x-button>Tandai siap diambil</x-button>
            </form>
        @else
            <form method="POST" action="{{ route('seller.orders.ship', $order) }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <h2 class="font-bold">Kirim pesanan</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-input name="courier" label="Kurir" placeholder="JNE / J&T / SiCepat" required />
                    <x-input name="tracking_no" label="Nomor resi" required />
                </div>
                <x-file-upload name="package_photo" label="Foto paket" />
                <x-button>Tandai dikirim</x-button>
            </form>
        @endif
    </section>
@elseif ($order->status === S::ReadyForPickup)
    <section class="space-y-3 rounded-2xl bg-gradient-to-br from-violet-700 to-fuchsia-700 p-5 text-white shadow-xl animate-fade-up">
        <h2 class="font-bold">Serah terima: masukkan kode dari pembeli</h2>
        @if ($order->shipment?->pickup_locked_at)
            <p class="rounded-xl bg-white/15 p-3 text-sm">Verifikasi terkunci setelah 5 kali salah. Admin sudah diberi tahu; hubungi admin lewat chat.</p>
        @else
            <form method="POST" action="{{ route('seller.orders.pickup.verify', $order) }}" class="flex flex-wrap items-end gap-2">
                @csrf
                <div>
                    <label for="pickup-code" class="block text-sm font-semibold">Kode 6 digit</label>
                    <input id="pickup-code" name="code" inputmode="numeric" maxlength="6" autocomplete="off" required
                        class="mt-1 h-12 w-44 rounded-xl border-0 text-center font-mono text-2xl tracking-[0.3em] text-stone-900 focus:ring-2 focus:ring-amber-300">
                    @error('code') <p class="mt-1 text-xs font-semibold text-amber-200">{{ $message }}</p> @enderror
                </div>
                <button class="h-12 rounded-xl bg-white px-5 font-bold text-violet-700 shadow-lg transition hover:-translate-y-0.5 active:scale-95">Verifikasi</button>
            </form>
            <p class="text-xs text-white/85">Sisa percobaan: {{ \App\Services\FulfillmentService::MAX_PICKUP_ATTEMPTS - (int) $order->shipment?->pickup_code_attempts }}</p>
        @endif
    </section>
@elseif ($order->status === S::RefundRequested)
    <section class="space-y-3 rounded-2xl bg-white p-5 shadow-lg ring-1 ring-amber-700/20 animate-fade-up">
        <h2 class="font-bold">Kembalikan dana pembeli</h2>
        @if ($pendingRefund?->proof_path)
            <p class="text-sm text-stone-600">Bukti refund terkirim. Menunggu konfirmasi pembeli (otomatis dikonfirmasi setelah beberapa hari).</p>
        @else
            <p class="text-sm">Transfer <x-price :amount="app(\App\Services\RefundService::class)->refundableAmount($order)" class="text-lg" /> ke rekening pembeli, lalu unggah buktinya.</p>
            <form method="POST" action="{{ route('seller.orders.refund-proof', $order) }}" enctype="multipart/form-data" class="space-y-2">
                @csrf
                <x-file-upload name="proof" label="Bukti transfer refund" accept="image/jpeg,image/png,application/pdf" required />
                <x-button>Unggah bukti refund</x-button>
            </form>
        @endif
    </section>
@endif
