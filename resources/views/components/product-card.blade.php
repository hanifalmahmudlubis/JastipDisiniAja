@props(['product', 'href' => null])
{{-- Kartu produk gaya katalog butik (DESIGN.md revisi 5): foto di atas pasir, nama & harga kecil di bawahnya. --}}
@php
    $image = $product->images->first();
    $left = $product->remainingQuota();
    $href = $href ?? route('trips.product', [$product->trip_id, $product]);
@endphp
<article {{ $attributes->merge(['class' => 'group flex flex-col']) }}>
    <a href="{{ $href }}" class="relative block aspect-[4/5] overflow-hidden bg-sun-200">
        @if ($image)
            <img src="{{ Storage::disk('public')->url($image->path) }}" alt="{{ $product->name }}" loading="lazy" class="size-full object-cover">
        @else
            <span class="grid size-full place-items-center text-ink-400"><x-icon name="shopping-bag" class="size-9" /></span>
        @endif
        @if ($left === 0)
            <span class="absolute inset-x-0 bottom-0 bg-ink-900/80 py-2 text-center text-xs uppercase tracking-[0.14em] text-white">Kuota habis</span>
        @elseif ($left <= 3)
            <span class="absolute left-2 top-2 bg-ink-50 px-2 py-0.5 text-xs text-bloom-700">Sisa {{ $left }}</span>
        @endif
    </a>
    <div class="flex flex-1 flex-col pt-3">
        <div class="flex items-baseline justify-between gap-3">
            <a href="{{ $href }}" class="line-clamp-2 text-sm text-ink-900 hover:underline hover:underline-offset-4">{{ $product->name }}</a>
            <x-price :amount="$product->estimated_price" class="shrink-0 text-sm font-medium text-ink-900" />
        </div>
        <p class="mt-0.5 text-xs text-ink-500">+ fee <x-price :amount="$product->jastip_fee" class="text-ink-700" /> per barang</p>
        <div class="mt-auto pt-2">{{ $slot }}</div>
    </div>
</article>
