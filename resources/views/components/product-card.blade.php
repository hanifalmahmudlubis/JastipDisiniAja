@props(['product', 'href' => null])
{{-- Foto 1:1, nama 2 baris, harga estimasi + fee, sisa kuota (DESIGN.md §3). --}}
@php
    $image = $product->images->first();
    $left = $product->remainingQuota();
    $href = $href ?? route('trips.product', [$product->trip_id, $product]);
@endphp
<article {{ $attributes->merge(['class' => 'group flex flex-col overflow-hidden rounded-xl bg-white border border-ink-200 transition-all duration-300   hover:ring-bloom-700/30']) }}>
    <a href="{{ $href }}" class="relative block aspect-square overflow-hidden bg-ocean-50">
        @if ($image)
            <img src="{{ Storage::disk('public')->url($image->path) }}" alt="{{ $product->name }}" loading="lazy"
                class="size-full object-cover transition-transform duration-500 group-hover:scale-110">
        @else
            <span class="grid size-full place-items-center text-bloom-700/60"><x-icon name="shopping-bag" class="size-10" /></span>
        @endif
        @if ($left === 0)
            <span class="absolute inset-0 grid place-items-center bg-ink-900/50 text-sm font-bold text-white backdrop-blur-[2px]">Kuota habis</span>
        @elseif ($left <= 3)
            <span class="absolute left-2 top-2 rounded-full bg-bloom-600 px-2 py-0.5 text-xs font-bold text-white shadow ">Sisa {{ $left }}</span>
        @endif
    </a>
    <div class="flex flex-1 flex-col gap-1 p-3">
        <a href="{{ $href }}" class="line-clamp-2 text-sm font-semibold text-ink-900 hover:text-ocean-700">{{ $product->name }}</a>
        <p class="mt-auto"><x-price :amount="$product->estimated_price" class="text-base text-ink-900" /></p>
        <p class="text-xs text-ink-600">+ fee <x-price :amount="$product->jastip_fee" class="font-semibold text-bloom-700" /></p>
        {{ $slot }}
    </div>
</article>
