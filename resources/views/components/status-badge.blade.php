@props(['status'])
{{-- Warna selalu disertai teks (DESIGN.md §2.1). Status tak dikenal → tampil apa adanya, netral. --}}
@php
    $label = $status instanceof \BackedEnum && method_exists($status, 'label') ? $status->label() : (string) $status;
    $color = $status instanceof \BackedEnum && method_exists($status, 'color') ? $status->color() : 'neutral';
    $palette = [
        'success' => 'bg-green-50 text-green-700 ring-green-700/20',
        'warning' => 'bg-amber-50 text-amber-700 ring-amber-700/20',
        'danger' => 'bg-red-50 text-red-700 ring-red-700/20',
        'info' => 'bg-sky-50 text-sky-700 ring-sky-700/20',
        'neutral' => 'bg-stone-100 text-stone-700 ring-stone-700/15',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset '.($palette[$color] ?? $palette['neutral'])]) }}>{{ $label }}</span>
