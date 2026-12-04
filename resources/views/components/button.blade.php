@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'submit',
    'loading' => false,
])
@php
    // Gaya butik (DESIGN.md revisi 5): sudut siku, huruf kecil berjarak, petrol / garis.
    $variants = [
        'primary' => 'bg-ocean-600 text-white hover:bg-ocean-700',
        'accent' => 'bg-sun-200 text-ink-900 hover:bg-sun-300',
        'secondary' => 'bg-transparent text-ink-900 ring-1 ring-inset ring-ink-900 hover:bg-ink-900 hover:text-white',
        'danger' => 'bg-bloom-700 text-white hover:bg-bloom-800',
        'ghost' => 'bg-transparent text-ink-700 hover:bg-sun-100',
    ];
    $sizes = [
        'sm' => 'h-9 px-4 text-[0.7rem]',
        'md' => 'h-11 px-6 text-xs',
    ];
    $classes = 'inline-flex items-center justify-center gap-2 rounded-sm font-medium uppercase tracking-[0.14em] transition-colors duration-150 '
        .'disabled:pointer-events-none disabled:opacity-60 '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    {{-- Cegah submit ganda: nonaktif + spinner hanya setelah form benar-benar terkirim (DESIGN.md §3). --}}
    <button type="{{ $type }}"
        x-data="{ busy: {{ $loading ? 'true' : 'false' }} }"
        x-init="if ($el.type === 'submit' && $el.form) { $el.form.addEventListener('submit', () => busy = true) }"
        x-on:pageshow.window="busy = false"
        x-bind:disabled="busy"
        x-bind:aria-busy="busy"
        @disabled($loading)
        {{ $attributes->merge(['class' => $classes]) }}>
        <svg x-show="busy" x-cloak class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25" />
            <path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
        </svg>
        {{ $slot }}
    </button>
@endif
