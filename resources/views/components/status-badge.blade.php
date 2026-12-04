@props(['status'])
{{-- Warna selalu disertai teks (DESIGN.md §2.1). Status tak dikenal → tampil apa adanya, netral. --}}
@php
    $label = $status instanceof \BackedEnum && method_exists($status, 'label') ? $status->label() : (string) $status;
    $color = $status instanceof \BackedEnum && method_exists($status, 'color') ? $status->color() : 'neutral';
    $palette = [
        'success' => 'bg-ocean-50 text-ocean-800 ring-ocean-200',
        'warning' => 'bg-sun-200 text-ink-900 ring-sun-400',
        'danger' => 'bg-bloom-100 text-bloom-800 ring-bloom-200',
        'info' => 'bg-white text-ocean-700 ring-ocean-200',
        'neutral' => 'bg-ink-100 text-ink-700 ring-ink-200',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold ring-1 ring-inset '.($palette[$color] ?? $palette['neutral'])]) }}>{{ $label }}</span>
