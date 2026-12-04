@php
    use App\Enums\OrderStatus as S;
    $profile = $order->seller->sellerProfile;
    $payment = $order->payments->where('type', \App\Enums\PaymentType::Payment)->sortByDesc('id')->first();
    $rejected = $order->payments->where('type', \App\Enums\PaymentType::Payment)->where('status', \App\Enums\PaymentStatus::Rejected)->sortByDesc('id')->first();
@endphp
<x-app-layout :title="'Pesanan '.$order->code">
    <a href="{{ route('orders.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-teal-700"><x-icon name="arrow-left" class="size-4" /> Pesanan saya</a>

    <header class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-mono text-xl font-bold md:text-2xl">{{ $order->code }}</h1>
            <p class="text-sm text-stone-600">{{ $order->trip->title }}</p>
        </div>
        <x-status-badge :status="$order->status" class="text-sm" />
    </header>

    <div class="mt-5 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
        <x-order-stepper :order="$order" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_20rem]">
        <div class="space-y-6">
            {{-- Langkah berikutnya (DESIGN.md §5.4) --}}
            @if ($order->status === S::PendingPayment)
                <section class="overflow-hidden rounded-2xl bg-white shadow-lg ring-1 ring-amber-700/20 animate-fade-up">
                    <div class="flex items-center justify-between gap-2 bg-gradient-to-r from-amber-400 to-orange-400 px-5 py-3 text-stone-900">
                        <h2 class="font-bold">Langkah berikutnya: transfer</h2>
                        <x-countdown :until="$order->payment_due_at" />
                    </div>
                    <div class="space-y-4 p-5">
                        @if ($rejected)
                            <p class="rounded-xl bg-red-50 p-3 text-sm text-red-700">Bukti sebelumnya ditolak: {{ $rejected->rejection_reason }}. Unggah bukti yang benar.</p>
                        @endif
                        <p class="text-sm text-stone-600">Transfer tepat <x-price :amount="$order->grand_total" class="text-xl text-stone-900" /> ke rekening penjual:</p>
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-stone-50 p-4" x-data="{ copied: false }">
                            <div>
                                <p class="text-sm text-stone-600">{{ $profile?->bank_name }} a.n. {{ $profile?->bank_account_name }}</p>
                                <p class="font-mono text-xl font-bold tracking-wider">{{ $profile?->bank_account_no }}</p>
                            </div>
                            <button type="button" x-on:click="navigator.clipboard.writeText(@js($profile?->bank_account_no)); copied = true; setTimeout(() => copied = false, 2000)"
                                class="rounded-lg bg-white px-3 py-2 text-sm font-semibold text-teal-700 ring-1 ring-teal-700/40 transition active:scale-95">
                                <span x-show="!copied">Salin</span><span x-show="copied" x-cloak class="text-green-700">Tersalin ✓</span>
                            </button>
                        </div>
                        <p class="text-xs text-stone-600">Batas bayar {{ \App\Support\Format::datetime($order->payment_due_at) }}. Lewat batas, pesanan dibatalkan otomatis.</p>

                        <form method="POST" action="{{ route('orders.payment-proof', $order) }}" enctype="multipart/form-data" class="space-y-3">
                            @csrf
                            <x-file-upload name="proof" label="Bukti transfer" accept="image/jpeg,image/png,application/pdf" :max-kb="$maxKb" required hint="Foto/tangkapan layar atau PDF." />
                            <x-button class="w-full sm:w-auto">Upload bukti</x-button>
                        </form>
                    </div>
                </section>
            @elseif ($order->status === S::WaitingVerification)
                <section class="flex items-start gap-4 rounded-2xl bg-gradient-to-r from-sky-50 to-violet-50 p-5 ring-1 ring-sky-700/20 animate-fade-up">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-sky-700 text-white animate-float [animation-duration:5s]"><x-icon name="clock" /></span>
                    <div>
                        <h2 class="font-bold">Menunggu penjual memverifikasi transfer</h2>
                        <p class="text-sm text-stone-600">Bukti dikirim {{ \App\Support\Format::datetime($payment?->proof_uploaded_at) }}. Kamu akan mendapat notifikasi setelah diverifikasi.</p>
                        @if ($payment?->proof_path)
                            <a href="{{ route('files.payment-proof', $payment) }}" target="_blank" rel="noopener" class="mt-2 inline-block text-sm font-semibold text-sky-700 underline">Lihat bukti</a>
                        @endif
                    </div>
                </section>
            @elseif ($order->status === S::Paid)
                <section class="flex items-start gap-4 rounded-2xl bg-gradient-to-r from-green-50 to-teal-50 p-5 ring-1 ring-green-700/20 animate-fade-up">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-green-700 text-white"><x-icon name="check-badge" /></span>
                    <div>
                        <h2 class="font-bold">Pembayaran diterima</h2>
                        <p class="text-sm text-stone-600">Penjual akan membelikan barangmu saat trip berlangsung. Status akan berubah begitu barang dibeli.</p>
                    </div>
                </section>
            @endif

            @include('orders.partials.next-step')

            {{-- Barang --}}
            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                <h2 class="font-bold">Barang titipan</h2>
                <ul class="mt-3 divide-y divide-stone-100">
                    @foreach ($order->items as $item)
                        <li class="flex justify-between gap-3 py-2 text-sm">
                            <span>{{ $item->product_name_snapshot }}@if ($item->variant) <span class="text-stone-600">({{ $item->variant }})</span>@endif <span class="text-stone-600">× {{ $item->qty }}</span></span>
                            <x-price :amount="($item->estimated_price + $item->jastip_fee) * $item->qty" />
                        </li>
                    @endforeach
                </ul>
                <dl class="mt-3 space-y-1 border-t border-dashed border-stone-200 pt-3 text-sm">
                    <div class="flex justify-between"><dt class="text-stone-600">Estimasi barang</dt><dd><x-price :amount="$order->subtotal_estimated" class="font-semibold" /></dd></div>
                    <div class="flex justify-between"><dt class="text-stone-600">Fee jastip</dt><dd><x-price :amount="$order->fee_total" class="font-semibold" /></dd></div>
                    <div class="flex justify-between"><dt class="text-stone-600">Ongkir</dt><dd><x-price :amount="$order->shipping_cost" class="font-semibold" /></dd></div>
                    @if ($order->adjustment_total !== 0)
                        <div class="flex justify-between"><dt class="text-stone-600">Penyesuaian</dt><dd><x-price :amount="$order->adjustment_total" class="font-semibold" /></dd></div>
                    @endif
                    <div class="flex justify-between text-base"><dt class="font-bold">Total</dt><dd><x-price :amount="$order->grand_total" class="text-teal-700" /></dd></div>
                </dl>
            </section>

            {{-- Riwayat status --}}
            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200" x-data="{ open: false }">
                <button type="button" x-on:click="open = !open" :aria-expanded="open" class="flex w-full items-center justify-between font-bold">
                    Riwayat status <x-icon name="chevron-down" class="size-5 transition-transform duration-300" ::class="open && 'rotate-180'" />
                </button>
                <ol x-show="open" x-collapse class="mt-3 space-y-3 border-l-2 border-teal-700/20 pl-4">
                    @foreach ($order->histories->sortByDesc('id') as $history)
                        <li class="relative text-sm">
                            <span class="absolute -left-[1.4rem] top-1 size-3 rounded-full bg-gradient-to-br from-teal-600 to-violet-600"></span>
                            <p class="font-semibold">{{ $history->to_status->label() }}</p>
                            <p class="text-xs text-stone-600">{{ \App\Support\Format::datetime($history->created_at) }} · {{ $history->actor?->name ?? 'Sistem' }}</p>
                            @if ($history->note) <p class="text-stone-700">{{ $history->note }}</p> @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        <aside class="space-y-3 lg:sticky lg:top-20 lg:self-start">
            <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 animate-slide-in-right">
                <x-seller-badge :seller="$order->seller" />
                <div class="mt-3 border-t border-dashed border-stone-200 pt-3 text-sm">
                    @if ($order->fulfillment_method === \App\Enums\FulfillmentMethod::Pickup)
                        <p class="font-semibold">Ambil di tempat</p>
                        <p class="text-stone-600">{{ $order->pickupPoint?->name }}, {{ $order->pickupPoint?->address }} <x-map-link :point="$order->pickupPoint" class="text-teal-700" /></p>
                        @if ($order->pickupPoint?->opening_hours) <p class="text-xs text-stone-600">Jam: {{ $order->pickupPoint->opening_hours }}</p> @endif
                    @else
                        <p class="font-semibold">Dikirim ke</p>
                        <p class="text-stone-600">{{ $order->address_snapshot['recipient_name'] ?? '' }} ({{ $order->address_snapshot['phone'] ?? '' }})</p>
                        <p class="text-stone-600">{{ $order->address_snapshot['full_address'] ?? '' }}, {{ $order->address_snapshot['city'] ?? '' }}</p>
                    @endif
                </div>
                @if ($order->note)
                    <p class="mt-3 rounded-xl bg-stone-50 p-3 text-sm text-stone-700">Catatanmu: {{ $order->note }}</p>
                @endif
                <form method="POST" action="{{ route('chat.start') }}" class="mt-3">
                    @csrf
                    <input type="hidden" name="seller_id" value="{{ $order->seller_id }}">
                    <input type="hidden" name="order_id" value="{{ $order->id }}">
                    <x-button variant="secondary" size="sm" class="w-full"><x-icon name="chat" class="size-4" /> Chat penjual soal pesanan ini</x-button>
                </form>
            </div>
            @can('cancel', $order)
                <x-button type="button" variant="ghost" class="w-full text-red-700" x-data x-on:click="$dispatch('open-modal', 'batal-order')">Batalkan pesanan</x-button>
                <x-confirm-modal name="batal-order" title="Batalkan pesanan?" danger confirm-label="Ya, batalkan" :action="route('orders.cancel', $order)">
                    Pesanan belum dibayar, jadi bisa dibatalkan tanpa biaya.
                </x-confirm-modal>
            @endcan
        </aside>
    </div>
</x-app-layout>
