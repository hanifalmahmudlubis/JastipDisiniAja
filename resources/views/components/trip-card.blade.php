@props(['trip'])
{{--
    Kartu jastip. Gambar = foto sampul jastip, atau foto galeri yang dipilih penjual untuk jastip ini;
    bila belum ada, blok warna polos berisi nama kota (tanpa ilustrasi).
--}}
@php
    $origin = \App\Support\Palette::shortCity($trip->originCity?->name);
    $destination = \App\Support\Palette::shortCity($trip->destinationCity?->name);
    $sameMonth = $trip->depart_date->isSameMonth($trip->return_date);
    $dates = $trip->depart_date->translatedFormat('j').($sameMonth ? '' : ' '.$trip->depart_date->translatedFormat('M')).'–'.$trip->return_date->translatedFormat('j M');
    $profile = $trip->seller?->sellerProfile;
    $slotsLeft = $trip->quota_orders ? max(0, $trip->quota_orders - ($trip->active_orders_count ?? 0)) : null;
    $meta = ($trip->products_count ?? $trip->products()->count()).' barang'.($slotsLeft !== null ? ", sisa {$slotsLeft} slot" : '');
    $galleryImage = $trip->relationLoaded('galleryImages') ? $trip->galleryImages->first() : $trip->galleryImages()->first();
    $photo = $trip->cover_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($trip->cover_path) : $galleryImage?->url();
@endphp
<a href="{{ route('trips.show', $trip) }}" {{ $attributes->merge(['class' => 'group flex flex-col']) }}>
    <div class="relative aspect-[4/3] overflow-hidden rounded-2xl bg-mist-100">
        @if ($photo)
            <img src="{{ $photo }}" alt="{{ $galleryImage?->caption ?: 'Foto jastip ke '.$destination }}" loading="lazy" class="size-full object-cover transition-transform duration-700 ease-out group-hover:scale-105">
        @else
            <div class="flex size-full items-end p-5">
                <p class="font-display text-3xl font-bold leading-none text-ocean-800">{{ $destination }}</p>
            </div>
        @endif
        <div class="absolute left-3 top-3">
            @if ($trip->status === \App\Enums\TripStatus::Open)
                <x-countdown :until="$trip->close_order_at" compact />
            @else
                <x-status-badge :status="$trip->status" />
            @endif
        </div>
    </div>

    <div class="flex flex-1 flex-col pt-3">
        <p class="text-sm text-ink-500">{{ $origin }} ke {{ $destination }}</p>
        <p class="mt-0.5 line-clamp-2 font-semibold leading-snug text-ink-900 group-hover:text-coral-700">{{ $trip->title }}</p>
        <p class="mt-1 truncate text-sm text-ink-500">
            {{ $profile?->shop_name ?? $trip->seller?->name }}
            @if ($profile?->rating_count) <span class="text-ink-700"><span class="text-[#E5A100]">★</span> {{ number_format((float) $profile->rating_avg, 1) }}</span> @endif
        </p>
        <div class="mt-auto pt-2">
            <p class="font-bold text-coral-700">{{ $dates }}</p>
            <p class="text-xs {{ $slotsLeft !== null && $slotsLeft <= 3 ? 'text-bloom-700' : 'text-ink-500' }}">{{ $meta }}</p>
        </div>
    </div>
    <span class="sr-only">Jastip dari {{ $origin }} ke {{ $destination }}</span>
</a>
