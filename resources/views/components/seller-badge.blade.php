@props(['seller', 'size' => 'sm'])
{{-- Avatar, nama toko, ✓ terverifikasi, ★ rata-rata (DESIGN.md §3 "Kepercayaan di depan"). --}}
@php
    $profile = $seller->sellerProfile;
    $name = $profile?->shop_name ?? $seller->name;
    $big = $size === 'lg';
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex min-w-0 items-center gap-2']) }}>
    <span class="grid shrink-0 place-items-center rounded-full bg-gradient-to-br {{ \App\Support\Palette::gradient($name) }} font-bold text-white shadow-sm {{ $big ? 'size-12 text-lg' : 'size-8 text-sm' }}">
        {{ mb_strtoupper(mb_substr($name, 0, 1)) }}
    </span>
    <span class="min-w-0">
        <span class="flex items-center gap-1">
            <span class="truncate font-semibold text-stone-900 {{ $big ? 'text-base' : 'text-sm' }}">{{ $name }}</span>
            @if ($seller->isSeller())
                <span class="inline-flex shrink-0 items-center gap-0.5 text-xs font-semibold text-teal-700">
                    <x-icon name="check-badge" class="size-4" /> Terverifikasi
                </span>
            @endif
        </span>
        <span class="flex items-center gap-2 text-xs text-stone-600">
            @if (($profile?->rating_count ?? 0) > 0)
                <x-rating-stars :value="$profile->rating_avg" :count="$profile->rating_count" />
            @else
                <span class="rounded-full bg-violet-100 px-2 py-0.5 font-semibold text-violet-800">Baru</span>
            @endif
            @if ($profile?->is_trusted)
                <span class="rounded-full bg-gradient-to-r from-violet-700 to-fuchsia-700 px-2 py-0.5 font-semibold text-white">Jastiper Terpercaya</span>
            @endif
        </span>
    </span>
</span>
