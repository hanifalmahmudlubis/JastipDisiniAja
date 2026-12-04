@props(['trip'])
{{--
    Kartu jastip gaya kartu produk toko modern (DESIGN.md revisi 8 "Etalase"):
    kotak abu muda berisi gambar kota (zoom halus saat disorot), judul tebal, tanggal, tombol bulat.
--}}
@php
    $origin = \App\Support\Palette::shortCity($trip->originCity?->name);
    $destination = \App\Support\Palette::shortCity($trip->destinationCity?->name);
    $sameMonth = $trip->depart_date->isSameMonth($trip->return_date);
    $dates = $trip->depart_date->translatedFormat('j').($sameMonth ? '' : ' '.$trip->depart_date->translatedFormat('M')).'–'.$trip->return_date->translatedFormat('j M');
    $profile = $trip->seller?->sellerProfile;
    $slotsLeft = $trip->quota_orders ? max(0, $trip->quota_orders - ($trip->active_orders_count ?? 0)) : null;
    $meta = ($trip->products_count ?? $trip->products()->count()).' barang'.($slotsLeft !== null ? ", sisa {$slotsLeft} slot" : '');
@endphp
<a href="{{ route('trips.show', $trip) }}" {{ $attributes->merge(['class' => 'group flex flex-col']) }}>
    <div class="relative aspect-[4/3] overflow-hidden rounded-2xl bg-ink-100">
        @if ($trip->cover_path)
            <img src="{{ Storage::disk('public')->url($trip->cover_path) }}" alt="" loading="lazy" class="size-full object-cover transition-transform duration-700 ease-out group-hover:scale-105">
        @else
            <x-city-art :city="$trip->destinationCity?->name" class="size-full pt-9 transition-transform duration-700 ease-out group-hover:scale-105" />
        @endif
        <div class="absolute left-3 top-3">
            @if ($trip->status === \App\Enums\TripStatus::Open)
                <x-countdown :until="$trip->close_order_at" compact />
            @else
                <x-status-badge :status="$trip->status" />
            @endif
        </div>
    </div>

    <div class="flex flex-1 flex-col pt-4">
        <p class="text-sm text-ink-500">{{ $origin }} <span class="text-gold-600">→</span> {{ $destination }}</p>
        <p class="mt-0.5 line-clamp-2 font-semibold leading-snug text-ink-900">{{ $trip->title }}</p>
        <p class="mt-1 truncate text-sm text-ink-500">
            {{ $profile?->shop_name ?? $trip->seller?->name }}
            @if ($profile?->rating_count) <span class="text-ink-700">★ {{ number_format((float) $profile->rating_avg, 1) }}</span> @endif
        </p>
        <div class="mt-auto flex items-end justify-between gap-3 pt-3">
            <div>
                <p class="font-bold text-gold-700">{{ $dates }}</p>
                <p class="text-xs {{ $slotsLeft !== null && $slotsLeft <= 3 ? 'text-bloom-700' : 'text-ink-500' }}">{{ $meta }}</p>
            </div>
            <span class="grid size-10 shrink-0 place-items-center rounded-full border border-ink-300 text-ink-900 transition-colors duration-300 group-hover:border-gold-500 group-hover:bg-gold-500" aria-hidden="true">
                <x-icon name="arrow-right" class="size-4 transition-transform duration-300 group-hover:translate-x-0.5" />
            </span>
        </div>
    </div>
    <span class="sr-only">Jastip dari {{ $origin }} ke {{ $destination }}</span>
</a>
