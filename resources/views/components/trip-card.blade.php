@props(['trip'])
{{--
    Kartu jastip bergaya katalog butik (DESIGN.md revisi 5): blok pasir sebagai "foto produk" berisi rute kota
    dalam serif, keterangan kecil di bawahnya — seperti kartu produk di toko pakaian.
--}}
@php
    $origin = \App\Support\Palette::shortCity($trip->originCity?->name);
    $destination = \App\Support\Palette::shortCity($trip->destinationCity?->name);
    $sameMonth = $trip->depart_date->isSameMonth($trip->return_date);
    $dates = $trip->depart_date->translatedFormat('j').($sameMonth ? '' : ' '.$trip->depart_date->translatedFormat('M')).'–'.$trip->return_date->translatedFormat('j M Y');
    $profile = $trip->seller?->sellerProfile;
@endphp
<a href="{{ route('trips.show', $trip) }}" {{ $attributes->merge(['class' => 'group block']) }}>
    <div class="relative flex aspect-[4/3] flex-col justify-between overflow-hidden bg-sun-200 p-5">
        @if ($trip->cover_path)
            <img src="{{ Storage::disk('public')->url($trip->cover_path) }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover">
            <span class="absolute inset-0 bg-ink-900/35" aria-hidden="true"></span>
        @endif
        <div class="relative flex items-start justify-between gap-2">
            @if ($trip->status === \App\Enums\TripStatus::Open)
                <x-countdown :until="$trip->close_order_at" compact />
            @else
                <x-status-badge :status="$trip->status" />
            @endif
        </div>
        <div class="relative {{ $trip->cover_path ? 'text-white' : 'text-ink-900' }}">
            <p class="text-sm {{ $trip->cover_path ? 'text-white/85' : 'text-ink-600' }}">dari {{ $origin }}</p>
            <p class="font-display text-[2.1rem] italic leading-tight">{{ $destination }}</p>
            <p class="mt-1 text-xs {{ $trip->cover_path ? 'text-white/85' : 'text-ink-600' }}">{{ $dates }}</p>
        </div>
    </div>

    <div class="pt-3">
        <div class="flex items-baseline justify-between gap-3">
            <p class="truncate text-xs text-ink-500">
                {{ $profile?->shop_name ?? $trip->seller?->name }}
                @if ($profile?->rating_count) <span class="ml-1 text-ink-700">★ {{ number_format((float) $profile->rating_avg, 1) }}</span> @endif
            </p>
            <p class="shrink-0 text-xs text-ink-500">{{ $trip->products_count ?? $trip->products()->count() }} barang</p>
        </div>
        <p class="mt-1 line-clamp-2 leading-snug text-ink-900 group-hover:underline group-hover:decoration-ink-300 group-hover:underline-offset-4">{{ $trip->title }}</p>
        @if ($trip->quota_orders)
            @php($left = max(0, $trip->quota_orders - ($trip->active_orders_count ?? 0)))
            <p class="mt-1 text-xs {{ $left <= 3 ? 'text-bloom-700' : 'text-ink-500' }}">Sisa {{ $left }} slot</p>
        @endif
        <span class="sr-only">Jastip dari {{ $origin }} ke {{ $destination }}</span>
    </div>
</a>
