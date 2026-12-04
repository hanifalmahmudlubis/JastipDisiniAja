@php($reasons = ['not_as_described' => 'Barang tidak sesuai', 'not_received' => 'Barang tidak sampai', 'seller_unresponsive' => 'Penjual tidak merespons', 'refund_not_received' => 'Refund belum diterima', 'other' => 'Lainnya'])
<x-layouts.admin :title="'Sengketa '.$order->code">
    <a href="{{ route('admin.disputes.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-ocean-700"><x-icon name="arrow-left" class="size-4" /> Semua sengketa</a>

    <section class="relative overflow-hidden rounded-xl bg-bloom-700 p-6 text-white shadow-lg ">
        <div class="relative flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-sm text-white/90">Sengketa pesanan</p>
                <h1 class="font-mono text-2xl font-extrabold"><a href="{{ route('admin.orders.show', $order) }}" class="hover:underline">{{ $order->code }}</a></h1>
                <p class="mt-1 text-sm text-white/90">{{ $order->buyer?->name }} (pembeli) vs {{ $order->seller?->name }} (penjual)</p>
            </div>
            <x-status-badge :status="$dispute->status" class="bg-white text-ink-900" />
        </div>
        <div class="relative mt-4 rounded-xl bg-white/15 p-4 text-sm ">
            <p class="font-semibold">{{ $reasons[$dispute->reason] ?? $dispute->reason }} — dibuka {{ $dispute->opener?->name }}, {{ \App\Support\Format::datetime($dispute->created_at) }}</p>
            <p class="mt-1 whitespace-pre-line">{{ $dispute->description }}</p>
        </div>
    </section>

    <div class="flex flex-wrap gap-2">
        @if ($conversation)
            <x-button :href="route('chat.show', $conversation)" variant="accent" size="sm"><x-icon name="chat" class="size-4" /> Buka chat sengketa</x-button>
        @endif
        @if ($dispute->status === \App\Enums\DisputeStatus::Open)
            <form method="POST" action="{{ route('admin.disputes.review', $dispute) }}">@csrf<x-button variant="secondary" size="sm">Tandai sedang ditinjau</x-button></form>
        @endif
    </div>

    @if ($dispute->status === \App\Enums\DisputeStatus::Decided)
        <section class="rounded-xl bg-white p-5 border border-ink-200">
            <h2 class="font-bold">Keputusan</h2>
            <p class="mt-1 text-sm">{{ $dispute->decision?->label() }}@if ($dispute->refund_amount) · refund @rupiah($dispute->refund_amount)@endif — oleh {{ $dispute->decider?->name }}, {{ \App\Support\Format::datetime($dispute->decided_at) }}</p>
            <p class="mt-2 whitespace-pre-line rounded-xl bg-ink-50 p-3 text-sm">{{ $dispute->decision_note }}</p>
        </section>
    @elseif ($order->status === \App\Enums\OrderStatus::Disputed)
        <form method="POST" action="{{ route('admin.disputes.decide', $dispute) }}" class="space-y-4 rounded-xl bg-white p-5 shadow-lg ring-1 ring-bloom-700/20"
            x-data="{ outcome: @js(old('outcome', 'complete')) }">
            @csrf
            <h2 class="font-bold">Putuskan sengketa</h2>
            <fieldset class="space-y-2">
                <legend class="sr-only">Keputusan</legend>
                @foreach (\App\Services\DisputeService::OUTCOMES as $value => $label)
                    <label class="flex cursor-pointer items-center gap-3 rounded-xl p-3 ring-1 transition-all" :class="outcome === @js($value) ? 'bg-ocean-50 ring-ocean-700' : 'ring-ink-200 hover:bg-ink-50'">
                        <input type="radio" name="outcome" value="{{ $value }}" x-model="outcome" class="size-4 text-ocean-700 focus:ring-ocean-700">
                        <span class="text-sm font-semibold">{{ $label }}</span>
                    </label>
                @endforeach
            </fieldset>
            <div x-show="outcome === 'refund'" x-cloak x-transition>
                <x-input name="refund_amount" type="number" min="1" :max="$refundable" label="Nominal refund (Rp)" :value="$refundable"
                    hint="Maksimal {{ \App\Support\Format::rupiah($refundable) }} — total dana yang diterima penjual dikurangi refund sebelumnya." />
            </div>
            <x-textarea name="note" label="Alasan keputusan (dikirim ke chat sengketa)" rows="3" required />
            <x-button variant="danger">Simpan keputusan</x-button>
        </form>
    @endif

    @include('admin.orders._detail')
</x-layouts.admin>
