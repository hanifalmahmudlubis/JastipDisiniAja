@props(['trip'])
{{--
    Kartu jastip = boarding pass (elemen yang paling diingat, DESIGN.md revisi 4 Des 2026):
    kode kota besar, garis sobekan, stiker kuning batas tutup. Selebihnya tenang.
--}}
@php
    $origin = \App\Support\Palette::shortCity($trip->originCity?->name);
    $destination = \App\Support\Palette::shortCity($trip->destinationCity?->name);
    $sameMonth = $trip->depart_date->isSameMonth($trip->return_date);
    $dates = $trip->depart_date->translatedFormat('j').($sameMonth ? '' : ' '.$trip->depart_date->translatedFormat('M')).'–'.$trip->return_date->translatedFormat('j M');
@endphp
<a href="{{ route('trips.show', $trip) }}"
    {{ $attributes->merge(['class' => 'group relative block rounded-[14px] border border-ink-200 bg-white transition-colors hover:border-ocean-600 focus-visible:border-ocean-600']) }}>
    <div class="px-5 pb-4 pt-4">
        <div class="flex items-center justify-between gap-2 text-xs text-ink-600">
            <span>{{ $dates }}</span>
            @if ($trip->status === \App\Enums\TripStatus::Open)
                <x-countdown :until="$trip->close_order_at" compact />
            @else
                <x-status-badge :status="$trip->status" />
            @endif
        </div>

        <div class="mt-3 grid grid-cols-[auto_1fr_auto] items-end gap-3">
            <div>
                <p class="font-display text-3xl font-extrabold leading-none tracking-tight text-ink-900">{{ \App\Support\Palette::code($trip->originCity?->name) }}</p>
                <p class="mt-1 max-w-24 truncate text-xs text-ink-600">{{ $origin }}</p>
            </div>
            <div class="mb-5 flex items-center gap-1 text-ocean-600" aria-hidden="true">
                <span class="h-0 flex-1 border-t-2 border-dotted border-ink-300"></span>
                <svg viewBox="0 0 24 24" class="size-5" fill="currentColor"><path d="M21.5 15.5v-2l-8-5V3a1.5 1.5 0 0 0-3 0v5.5l-8 5v2l8-2.5V18l-2 1.5V21l3.5-1 3.5 1v-1.5l-2-1.5v-5z" transform="rotate(90 12 12)"/></svg>
                <span class="h-0 flex-1 border-t-2 border-dotted border-ink-300"></span>
            </div>
            <div class="text-right">
                <p class="font-display text-3xl font-extrabold leading-none tracking-tight text-ocean-600">{{ \App\Support\Palette::code($trip->destinationCity?->name) }}</p>
                <p class="ml-auto mt-1 max-w-24 truncate text-xs text-ink-600">{{ $destination }}</p>
            </div>
        </div>
        <span class="sr-only">Jastip dari {{ $origin }} ke {{ $destination }}</span>
    </div>

    {{-- Sobekan tiket: dua lekukan + garis putus --}}
    <div aria-hidden="true" class="relative">
        <span class="absolute -left-px top-1/2 size-4 -translate-x-1/2 -translate-y-1/2 rounded-full border border-ink-200 bg-ink-50 [clip-path:inset(0_0_0_50%)] group-hover:border-ocean-600"></span>
        <span class="absolute -right-px top-1/2 size-4 -translate-y-1/2 translate-x-1/2 rounded-full border border-ink-200 bg-ink-50 [clip-path:inset(0_50%_0_0)] group-hover:border-ocean-600"></span>
        <div class="mx-4 border-t-2 border-dashed border-ink-200"></div>
    </div>

    <div class="space-y-3 px-5 pb-5 pt-4">
        <p class="line-clamp-2 font-semibold leading-snug text-ink-900">{{ $trip->title }}</p>
        <x-seller-badge :seller="$trip->seller" />
        <p class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-ink-600">
            <span>{{ $trip->products_count ?? $trip->products()->count() }} barang titipan</span>
            @if ($trip->quota_orders)
                @php($left = max(0, $trip->quota_orders - ($trip->active_orders_count ?? 0)))
                <span class="{{ $left <= 3 ? 'font-semibold text-bloom-700' : '' }}">Sisa {{ $left }} slot</span>
            @else
                <span>{{ collect($trip->shipping_methods)->map(fn ($m) => \App\Enums\ShippingMethod::tryFrom($m)?->label())->filter()->join(' atau ') }}</span>
            @endif
        </p>
    </div>
</a>
