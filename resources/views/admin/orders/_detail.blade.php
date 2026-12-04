{{-- Detail pesanan untuk admin (dipakai halaman pesanan & sengketa). Butuh: $order (relasi dimuat), $receiptCount. --}}
<div class="grid gap-4 lg:grid-cols-2">
    <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
        <h2 class="font-bold">Barang</h2>
        <ul class="mt-3 divide-y divide-stone-100 text-sm">
            @foreach ($order->items as $item)
                <li class="flex justify-between gap-3 py-2">
                    <span>
                        {{ $item->product_name_snapshot }}@if ($item->variant) ({{ $item->variant }})@endif × {{ $item->qty }}
                        @if ($item->status !== \App\Enums\ItemStatus::Active) <x-status-badge :status="$item->status" /> @endif
                        <span class="block text-xs text-stone-600">Estimasi @rupiah($item->estimated_price) · fee @rupiah($item->jastip_fee)@if ($item->actual_price !== null) · aktual @rupiah($item->actual_price)@endif</span>
                    </span>
                    <x-price :amount="($item->estimated_price + $item->jastip_fee) * $item->qty" />
                </li>
            @endforeach
        </ul>
        <dl class="mt-3 space-y-1 border-t border-dashed border-stone-200 pt-3 text-sm">
            <div class="flex justify-between"><dt>Ongkir</dt><dd>@rupiah($order->shipping_cost)</dd></div>
            <div class="flex justify-between"><dt>Selisih harga</dt><dd>@rupiah($order->adjustment_total)</dd></div>
            <div class="flex justify-between font-bold"><dt>Total</dt><dd class="text-teal-700">@rupiah($order->grand_total)</dd></div>
        </dl>
        @if ($receiptCount)
            <div class="mt-3 flex flex-wrap gap-2">
                @for ($i = 0; $i < $receiptCount; $i++)
                    <a href="{{ route('files.receipt', [$order, $i]) }}" target="_blank" rel="noopener" class="rounded-lg bg-stone-100 px-3 py-1.5 text-sm font-semibold text-teal-700 hover:bg-teal-50">Struk {{ $i + 1 }}</a>
                @endfor
            </div>
        @endif
    </section>

    <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
        <h2 class="font-bold">Pembayaran & refund</h2>
        <ul class="mt-3 divide-y divide-stone-100 text-sm">
            @forelse ($order->payments->sortBy('id') as $payment)
                <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                    <span>
                        <span class="font-semibold">{{ $payment->type->label() }}</span> <x-status-badge :status="$payment->status" />
                        <span class="block text-xs text-stone-600">
                            @if ($payment->proof_uploaded_at) bukti {{ \App\Support\Format::datetime($payment->proof_uploaded_at) }} @endif
                            @if ($payment->verifier) · diverifikasi {{ $payment->verifier->name }} @endif
                            @if ($payment->rejection_reason) · {{ $payment->rejection_reason }} @endif
                        </span>
                    </span>
                    <span class="flex items-center gap-2">
                        <x-price :amount="$payment->amount" />
                        @if ($payment->proof_path)
                            <a href="{{ route('files.payment-proof', $payment) }}" target="_blank" rel="noopener" class="text-xs font-semibold text-teal-700 underline">Bukti</a>
                        @endif
                    </span>
                </li>
            @empty
                <li class="py-2 text-stone-600">Belum ada pembayaran.</li>
            @endforelse
        </ul>
    </section>
</div>

<section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
    <h2 class="font-bold">Riwayat status</h2>
    <ol class="stagger mt-3 space-y-3 border-l-2 border-teal-700/20 pl-4 text-sm">
        @foreach ($order->histories->sortBy('id') as $history)
            <li class="relative">
                <span aria-hidden="true" class="absolute -left-[1.4rem] top-1 size-3 rounded-full bg-gradient-to-br from-teal-600 to-violet-600 ring-2 ring-white"></span>
                <x-status-badge :status="$history->to_status" />
                <span class="text-stone-600">{{ \App\Support\Format::datetime($history->created_at) }} · {{ $history->actor?->name ?? 'Sistem' }}</span>
                @if ($history->note) <p class="mt-0.5 text-stone-700">{{ $history->note }}</p> @endif
            </li>
        @endforeach
    </ol>
</section>
