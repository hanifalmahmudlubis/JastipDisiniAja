@props(['trip'])
{{--
    Kartu jastip ala kartu produk toko modern (DESIGN.md revisi 6 "Hutan"):
    area mint sebagai "foto" berisi rute, keterangan di bawah, tombol bulat hijau gelap.
--}}
@php
    $origin = \App\Support\Palette::shortCity($trip->originCity?->name);
    $destination = \App\Support\Palette::shortCity($trip->destinationCity?->name);
    $sameMonth = $trip->depart_date->isSameMonth($trip->return_date);
    $dates = $trip->depart_date->translatedFormat('j').($sameMonth ? '' : ' '.$trip->depart_date->translatedFormat('M')).'–'.$trip->return_date->translatedFormat('j M');
    $profile = $trip->seller?->sellerProfile;
@endphp
<a href="{{ route('trips.show', $trip) }}" {{ $attributes->merge(['class' => 'group flex flex-col rounded-2xl border border-ink-200 bg-white p-3 transition-colors hover:border-ocean-300']) }}>
    <div class="relative flex aspect-[5/4] flex-col overflow-hidden rounded-xl bg-sun-100 p-4">
        @if ($trip->cover_path)
            <img src="{{ Storage::disk('public')->url($trip->cover_path) }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover">
            <span class="absolute inset-0 bg-ink-900/30" aria-hidden="true"></span>
        @endif
        <div class="relative flex items-start justify-between gap-2">
            @if ($trip->status === \App\Enums\TripStatus::Open)
                <x-countdown :until="$trip->close_order_at" compact />
            @else
                <x-status-badge :status="$trip->status" />
            @endif
        </div>
        @unless ($trip->cover_path)
            <x-city-art :city="$trip->destinationCity?->name" class="relative mx-auto mt-1 min-h-0 w-full flex-1" />
        @endunless
        <div class="relative mt-auto {{ $trip->cover_path ? 'text-white' : 'text-ink-900' }}">
            <p class="text-xs font-medium {{ $trip->cover_path ? 'text-white/85' : 'text-ink-500' }}">{{ $origin }} ke</p>
            <p class="font-display text-[1.6rem] font-extrabold uppercase leading-none">{{ $destination }}</p>
        </div>
    </div>

    <div class="flex flex-1 flex-col px-1 pb-1 pt-3">
        <p class="line-clamp-2 font-semibold leading-snug text-ink-900">{{ $trip->title }}</p>
        <p class="mt-1 truncate text-sm text-ink-500">
            {{ $profile?->shop_name ?? $trip->seller?->name }}
            @if ($profile?->rating_count) <span class="text-ink-700">★ {{ number_format((float) $profile->rating_avg, 1) }}</span> @endif
        </p>
        <div class="mt-auto flex items-end justify-between gap-3 pt-3">
            <div class="text-sm">
                <p class="font-bold text-ink-900">{{ $dates }}</p>
                @php
                    $slotsLeft = $trip->quota_orders ? max(0, $trip->quota_orders - ($trip->active_orders_count ?? 0)) : null;
                    $meta = ($trip->products_count ?? $trip->products()->count()).' barang'.($slotsLeft !== null ? ", sisa {$slotsLeft} slot" : '');
                @endphp
                <p class="text-xs {{ $slotsLeft !== null && $slotsLeft <= 3 ? 'text-bloom-700' : 'text-ink-500' }}">{{ $meta }}</p>
            </div>
            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-ocean-900 text-white transition-colors group-hover:bg-ocean-600" aria-hidden="true">
                <x-icon name="arrow-right" class="size-4" />
            </span>
        </div>
    </div>
    <span class="sr-only">Jastip dari {{ $origin }} ke {{ $destination }}</span>
</a>
