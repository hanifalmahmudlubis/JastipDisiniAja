@props(['product', 'href' => null])
{{-- Kartu produk ala toko modern (DESIGN.md revisi 6): foto di area mint, nama, harga tebal, tombol di bawah. --}}
@php
    $image = $product->images->first();
    $left = $product->remainingQuota();
    $href = $href ?? route('trips.product', [$product->trip_id, $product]);
@endphp
<article {{ $attributes->merge(['class' => 'flex flex-col rounded-2xl border border-ink-200 bg-white p-3']) }}>
    <a href="{{ $href }}" class="relative block aspect-square overflow-hidden rounded-xl bg-sun-100">
        @if ($image)
            <img src="{{ Storage::disk('public')->url($image->path) }}" alt="{{ $product->name }}" loading="lazy" class="size-full object-cover">
        @else
            {{-- Ilustrasi tas belanja (sampai penjual mengunggah foto produk) --}}
            <svg viewBox="0 0 160 160" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" class="size-full p-6 text-ink-900" aria-hidden="true">
                <circle cx="124" cy="34" r="11" class="fill-sun-300" stroke="none" />
                <path d="M20 136h120" />
                <path d="M44 62h72l6 74H38Z" class="fill-white" />
                <path d="M62 62v-8a18 18 0 0 1 36 0v8" />
                <path d="M58 78a4 4 0 1 0 0 .1M102 78a4 4 0 1 0 0 .1" />
                <path d="M96 96l22 0 10 10-16 16-16-16Z" class="fill-sun-300" />
                <circle cx="112" cy="104" r="2.4" class="fill-ink-900" stroke="none" />
            </svg>
        @endif
        @if ($left === 0)
            <span class="absolute left-2 top-2 rounded-full bg-ink-900 px-2.5 py-0.5 text-xs font-semibold text-white">Kuota habis</span>
        @elseif ($left <= 3)
            <span class="absolute left-2 top-2 rounded-full bg-white px-2.5 py-0.5 text-xs font-semibold text-bloom-700">Sisa {{ $left }}</span>
        @endif
    </a>
    <div class="flex flex-1 flex-col px-1 pt-3">
        <a href="{{ $href }}" class="line-clamp-2 font-semibold leading-snug text-ink-900 hover:text-ocean-700">{{ $product->name }}</a>
        <p class="mt-1 text-xs text-ink-500">+ fee <x-price :amount="$product->jastip_fee" class="text-ink-700" /> per barang</p>
        <p class="mt-2"><x-price :amount="$product->estimated_price" class="text-lg font-bold text-ink-900" /></p>
        <div class="mt-auto pt-2">{{ $slot }}</div>
    </div>
</article>
