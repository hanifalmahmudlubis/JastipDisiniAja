@props(['order'])
{{-- Langkah order: horizontal (desktop) / vertikal (mobile), garis progres beranimasi (DESIGN.md §3, §5.4). --}}
@php
    use App\Enums\OrderStatus as S;
    $isPickup = $order->fulfillment_method === \App\Enums\FulfillmentMethod::Pickup;
    $steps = ['Bayar', 'Verifikasi', 'Dibeli', $isPickup ? 'Siap diambil' : 'Dikirim', 'Selesai'];
    $index = match ($order->status) {
        S::PendingPayment => 0,
        S::WaitingVerification => 1,
        S::Paid => 2,
        S::Purchased, S::PriceAdjustment => 2,
        S::ReadyForPickup, S::Shipped => 3,
        S::Delivered => 4,
        S::Completed => 5,
        default => null,
    };
    $done = $index ?? 0;
@endphp
@if ($index === null)
    <div {{ $attributes->merge(['class' => 'flex items-center gap-2 rounded-xl bg-ink-50 p-3 text-sm']) }}>
        <x-status-badge :status="$order->status" /> <span class="text-ink-600">Alur pesanan berhenti di status ini.</span>
    </div>
@else
    <ol {{ $attributes->merge(['class' => 'relative flex flex-col gap-4 md:flex-row md:gap-0']) }} aria-label="Progres pesanan">
        @foreach ($steps as $i => $label)
            @php($state = $i < $done ? 'done' : ($i === $done ? 'current' : 'todo'))
            <li class="relative flex items-center gap-3 md:flex-1 md:flex-col md:text-center" @if ($state === 'current') aria-current="step" @endif>
                @if (! $loop->last)
                    <span aria-hidden="true" class="absolute left-4 top-8 h-[calc(100%-1rem)] w-0.5 bg-ink-200 md:left-1/2 md:top-4 md:h-0.5 md:w-full">
                        <span class="block bg-ocean-600 transition-all duration-700 ease-out md:h-full {{ $i < $done ? 'h-full w-full' : 'h-0 w-0 md:h-full' }}"></span>
                    </span>
                @endif
                <span class="relative z-10 grid size-8 shrink-0 place-items-center rounded-full text-sm font-bold transition-all duration-500 {{ $state === 'done' ? 'bg-ocean-600 text-white' : ($state === 'current' ? 'bg-white text-ocean-700 ring-2 ring-ocean-700 ' : 'bg-white text-ink-400 ring-1 ring-ink-200') }}">
                    @if ($state === 'done') <x-icon name="check" class="size-4" /> @else {{ $i + 1 }} @endif
                </span>
                <span class="text-sm font-semibold md:mt-2 md:text-xs {{ $state === 'todo' ? 'text-ink-500' : 'text-ink-900' }}">{{ $label }}</span>
            </li>
        @endforeach
    </ol>
@endif
