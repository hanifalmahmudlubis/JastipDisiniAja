@props(['value' => 0, 'count' => null, 'size' => 'sm'])
{{-- Tampilan rating: ★ 4.8 (126). Mode input dibuat di Sprint 5 (form review). --}}
@php
    $value = round((float) $value, 1);
    $iconSize = $size === 'lg' ? 'size-6' : 'size-4';
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 font-semibold tabular-nums']) }}
    aria-label="Rating {{ number_format($value, 1) }} dari 5{{ $count !== null ? ", {$count} ulasan" : '' }}">
    <svg viewBox="0 0 20 20" class="{{ $iconSize }} text-amber-500" fill="currentColor" aria-hidden="true">
        <path d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" />
    </svg>
    <span aria-hidden="true">{{ number_format($value, 1) }}</span>
    @if ($count !== null)
        <span class="font-normal text-stone-600" aria-hidden="true">({{ $count }})</span>
    @endif
</span>
