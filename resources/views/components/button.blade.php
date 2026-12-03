@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'submit',
    'loading' => false,
])
@php
    $variants = [
        'primary' => 'bg-teal-700 text-white hover:bg-teal-800 active:bg-teal-800',
        'secondary' => 'bg-white text-teal-700 ring-1 ring-inset ring-teal-700 hover:bg-teal-50',
        'danger' => 'bg-red-700 text-white hover:bg-red-800',
        'ghost' => 'bg-transparent text-stone-700 hover:bg-stone-100',
    ];
    $sizes = [
        'sm' => 'h-9 px-3 text-sm',
        'md' => 'h-11 px-4 text-sm md:text-base',
    ];
    $classes = 'inline-flex items-center justify-center gap-2 rounded-lg font-semibold transition-colors '
        .'disabled:cursor-not-allowed disabled:opacity-60 '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    {{-- Cegah submit ganda: nonaktif + spinner hanya setelah form benar-benar terkirim
         (event submit terjadi setelah validasi browser lolos), DESIGN.md §3. --}}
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
