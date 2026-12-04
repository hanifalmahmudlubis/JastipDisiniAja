@php
    use App\Enums\OrderStatus as S;
    $proof = $order->payments->where('type', \App\Enums\PaymentType::Payment)->whereNotNull('proof_path')->sortByDesc('id')->first();
@endphp
<x-layouts.seller :title="'Pesanan '.$order->code">
    <a href="{{ route('seller.orders.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-teal-700"><x-icon name="arrow-left" class="size-4" /> Pesanan masuk</a>

    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-mono text-xl font-bold md:text-2xl">{{ $order->code }}</h1>
            <p class="text-sm text-stone-600">{{ $order->buyer->name }} · {{ $order->trip->title }}</p>
            {{-- Rating pembeli dari penjual lain — hanya terlihat oleh penjual. --}}
            <p class="mt-1 text-xs text-stone-600">
                @if ($buyerRating['count'])
                    Rating pembeli: tepat bayar <span class="font-semibold text-stone-900">★ {{ number_format($buyerRating['payment'], 1) }}</span> ·
                    komunikasi <span class="font-semibold text-stone-900">★ {{ number_format($buyerRating['communication'], 1) }}</span> ({{ $buyerRating['count'] }} penilaian)
                @else
                    Pembeli ini belum pernah dinilai penjual.
                @endif
            </p>
        </div>
        <x-status-badge :status="$order->status" class="text-sm" />
    </header>

    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200"><x-order-stepper :order="$order" /></div>

    @if ($order->status === S::WaitingVerification && $proof)
        <section class="overflow-hidden rounded-2xl bg-white shadow-lg ring-1 ring-amber-700/20 animate-fade-up">
            <div class="bg-gradient-to-r from-amber-400 to-orange-400 px-5 py-3 font-bold text-stone-900">Perlu verifikasi pembayaran</div>
            <div class="grid gap-4 p-5 sm:grid-cols-[10rem_1fr]">
                <a href="{{ route('files.payment-proof', $proof) }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl ring-1 ring-stone-200">
                    @if (str_ends_with(strtolower($proof->proof_path), '.pdf'))
                        <span class="grid aspect-[3/4] place-items-center bg-stone-100 text-sm font-semibold text-teal-700">Buka PDF</span>
                    @else
                        <img src="{{ route('files.payment-proof', $proof) }}" alt="Bukti transfer {{ $order->code }}" class="aspect-[3/4] w-full object-cover">
                    @endif
                </a>
                <div class="space-y-3 text-sm">
                    <p>Cek mutasi rekeningmu: harus ada transfer <x-price :amount="$proof->amount" class="text-lg" /> dari pembeli.</p>
                    <p class="text-stone-600">Dikirim {{ \App\Support\Format::datetime($proof->proof_uploaded_at) }}</p>
                    <div class="flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('seller.orders.payment.accept', $order) }}">@csrf <x-button>Terima pembayaran</x-button></form>
                        <x-button type="button" variant="danger" x-data x-on:click="$dispatch('open-modal', 'tolak-bukti')">Tolak bukti</x-button>
                    </div>
                </div>
            </div>
        </section>
        <x-confirm-modal name="tolak-bukti" title="Tolak bukti transfer?" danger confirm-label="Tolak" :action="route('seller.orders.payment.reject', $order)" reason-label="Alasan (dilihat pembeli)">
            Pembeli mendapat 24 jam untuk mengunggah ulang.
        </x-confirm-modal>
    @endif

    @include('seller.orders.partials.actions')

    @if ($order->status === S::Paid)
        <div class="flex justify-end">
            <x-button type="button" variant="ghost" class="text-red-700" x-data x-on:click="$dispatch('open-modal', 'ajukan-refund')">Barang tidak bisa dibelikan</x-button>
        </div>
        <x-confirm-modal name="ajukan-refund" title="Ajukan refund?" danger confirm-label="Ajukan refund" :action="route('seller.orders.refund', $order)" reason-label="Alasan (dilihat pembeli)">
            Kamu wajib mentransfer balik dana pembeli dan mengunggah buktinya.
        </x-confirm-modal>
    @endif

    @if ($canRateBuyer)
        <form method="POST" action="{{ route('seller.orders.buyer-rating', $order) }}" class="space-y-4 rounded-2xl bg-gradient-to-r from-violet-50 to-fuchsia-50 p-5 ring-1 ring-violet-700/20 animate-fade-up">
            @csrf
            <div>
                <h2 class="font-bold">Nilai pembeli ini</h2>
                <p class="text-sm text-stone-600">Hanya terlihat oleh penjual lain, membantu mereka mengenal pembeli.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-star-input name="rating_payment" label="Tepat waktu membayar" size="sm" required />
                <x-star-input name="rating_communication" label="Mudah dihubungi" size="sm" required />
            </div>
            <x-textarea name="note" label="Catatan (opsional)" rows="2" maxlength="500" />
            <x-button variant="accent" size="sm">Kirim penilaian</x-button>
        </form>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
            <h2 class="font-bold">Barang</h2>
            <ul class="mt-3 divide-y divide-stone-100 text-sm">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-3 py-2">
                        <span>{{ $item->product_name_snapshot }}@if ($item->variant) ({{ $item->variant }})@endif × {{ $item->qty }}</span>
                        <x-price :amount="($item->estimated_price + $item->jastip_fee) * $item->qty" />
                    </li>
                @endforeach
            </ul>
            <p class="mt-3 flex justify-between border-t border-dashed border-stone-200 pt-3 font-bold">Total <x-price :amount="$order->grand_total" class="text-teal-700" /></p>
            @if ($order->note) <p class="mt-3 rounded-xl bg-stone-50 p-3 text-sm">Catatan pembeli: {{ $order->note }}</p> @endif
        </section>
        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 text-sm">
            <h2 class="font-bold">Penerimaan</h2>
            @if ($order->fulfillment_method === \App\Enums\FulfillmentMethod::Pickup)
                <p class="mt-2">Ambil di <span class="font-semibold">{{ $order->pickupPoint?->name }}</span>, {{ $order->pickupPoint?->city?->name }}</p>
            @else
                <p class="mt-2 font-semibold">{{ $order->address_snapshot['recipient_name'] ?? '' }} · {{ $order->address_snapshot['phone'] ?? '' }}</p>
                <p class="text-stone-600">{{ $order->address_snapshot['full_address'] ?? '' }}, {{ $order->address_snapshot['district'] ?? '' }}, {{ $order->address_snapshot['city'] ?? '' }} {{ $order->address_snapshot['postal_code'] ?? '' }}</p>
            @endif
        </section>
    </div>
</x-layouts.seller>
