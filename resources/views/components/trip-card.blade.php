@props(['trip'])
{{--
    Kartu trip bergaya boarding pass (elemen visual utama, DESIGN.md §5.1 + revisi):
    rute kota asal → tujuan paling besar, strip gradasi per kota tujuan, sobekan tiket, countdown.
--}}
@php
    $origin = \App\Support\Palette::shortCity($trip->originCity?->name);
    $destination = \App\Support\Palette::shortCity($trip->destinationCity?->name);
    $gradient = \App\Support\Palette::gradient($destination);
    $sameMonth = $trip->depart_date->isSameMonth($trip->return_date);
@endphp
<a href="{{ route('trips.show', $trip) }}"
    {{ $attributes->merge(['class' => 'group relative block overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-200 transition-all duration-300 ease-out hover:-translate-y-1 hover:shadow-xl hover:shadow-teal-900/10 hover:ring-teal-700/30']) }}>
    {{-- Bagian atas: rute --}}
    <div class="relative overflow-hidden bg-gradient-to-br {{ $gradient }} p-4 text-white">
        @if ($trip->cover_path)
            <img src="{{ Storage::disk('public')->url($trip->cover_path) }}" alt="" loading="lazy"
                class="absolute inset-0 size-full object-cover opacity-30 mix-blend-overlay transition-transform duration-500 group-hover:scale-110">
        @endif
        <span aria-hidden="true" class="absolute -right-8 -top-8 size-28 rounded-full bg-white/15 transition-transform duration-500 group-hover:scale-150"></span>
        <div class="relative flex items-start justify-between gap-2">
            <p class="text-xs font-semibold text-white/85">
                {{ $trip->depart_date->translatedFormat('j') }}{{ $sameMonth ? '' : ' '.$trip->depart_date->translatedFormat('M') }}–{{ $trip->return_date->translatedFormat('j M') }}
            </p>
            @if ($trip->status === \App\Enums\TripStatus::Open)
                <x-countdown :until="$trip->close_order_at" compact />
            @else
                <x-status-badge :status="$trip->status" />
            @endif
        </div>
        <div class="relative mt-3 flex items-center gap-2">
            <span class="truncate text-lg font-extrabold tracking-tight">{{ $origin }}</span>
            <span class="flex flex-1 items-center gap-1 text-white/80" aria-hidden="true">
                <span class="h-px flex-1 border-t border-dashed border-white/60"></span>
                <svg viewBox="0 0 24 24" class="size-5 transition-transform duration-500 group-hover:translate-x-2" fill="currentColor"><path d="M21.5 15.5v-2l-8-5V3a1.5 1.5 0 0 0-3 0v5.5l-8 5v2l8-2.5V18l-2 1.5V21l3.5-1 3.5 1v-1.5l-2-1.5v-5z"/></svg>
                <span class="h-px flex-1 border-t border-dashed border-white/60"></span>
            </span>
            <span class="truncate text-2xl font-extrabold tracking-tight">{{ $destination }}</span>
        </div>
        <span class="sr-only">dari {{ $origin }} ke {{ $destination }}</span>
    </div>

    {{-- Sobekan tiket --}}
    <div aria-hidden="true" class="relative h-0">
        <span class="absolute -left-3 -top-3 size-6 rounded-full bg-stone-50 ring-1 ring-stone-200"></span>
        <span class="absolute -right-3 -top-3 size-6 rounded-full bg-stone-50 ring-1 ring-stone-200"></span>
    </div>

    {{-- Bagian bawah: detail --}}
    <div class="space-y-3 p-4">
        <p class="line-clamp-2 font-semibold text-stone-900">{{ $trip->title }}</p>
        <x-seller-badge :seller="$trip->seller" />
        <div class="flex items-center justify-between border-t border-dashed border-stone-200 pt-3 text-xs font-medium text-stone-600">
            <span class="inline-flex items-center gap-1"><x-icon name="shopping-bag" class="size-4 text-teal-700" /> {{ $trip->products_count ?? $trip->products()->count() }} produk</span>
            @if ($trip->quota_orders)
                @php($left = max(0, $trip->quota_orders - ($trip->active_orders_count ?? 0)))
                <span class="{{ $left <= 3 ? 'rounded-full bg-rose-50 px-2 py-0.5 font-semibold text-rose-700' : '' }}">sisa {{ $left }} slot</span>
            @else
                <span class="inline-flex items-center gap-1"><x-icon name="truck" class="size-4 text-violet-700" /> {{ collect($trip->shipping_methods)->map(fn ($m) => \App\Enums\ShippingMethod::tryFrom($m)?->label())->filter()->join(', ') }}</span>
            @endif
        </div>
    </div>
</a>
