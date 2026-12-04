@props(['status'])
{{-- Warna selalu disertai teks (DESIGN.md §2.1). Status tak dikenal → tampil apa adanya, netral. --}}
@php
    $label = $status instanceof \BackedEnum && method_exists($status, 'label') ? $status->label() : (string) $status;
    $color = $status instanceof \BackedEnum && method_exists($status, 'color') ? $status->color() : 'neutral';
    $palette = [
        'success' => 'bg-mist-100 text-ocean-800 ring-mist-200',
        'warning' => 'bg-coral-100 text-ink-900 ring-coral-200',
        'danger' => 'bg-bloom-50 text-bloom-700 ring-bloom-200',
        'info' => 'bg-white text-mist-700 ring-mist-200',
        'neutral' => 'bg-ink-100 text-ink-700 ring-ink-200',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset '.($palette[$color] ?? $palette['neutral'])]) }}>{{ $label }}</span>
