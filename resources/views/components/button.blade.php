@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'submit',
    'loading' => false,
])
@php
    // Warna & gerak sesuai DESIGN.md revisi (§2.1 tambahan, §2.6).
    $variants = [
        'primary' => 'bg-gradient-to-r from-teal-700 to-cyan-700 bg-[length:200%_100%] bg-left text-white shadow-md shadow-teal-700/25 hover:bg-right hover:shadow-lg hover:shadow-cyan-700/30',
        'accent' => 'bg-gradient-to-r from-violet-700 to-fuchsia-700 bg-[length:200%_100%] bg-left text-white shadow-md shadow-violet-700/25 hover:bg-right hover:shadow-lg hover:shadow-fuchsia-700/30',
        'secondary' => 'bg-white text-teal-700 ring-1 ring-inset ring-teal-700/60 hover:bg-teal-50 hover:ring-teal-700',
        'danger' => 'bg-red-700 text-white shadow-md shadow-red-700/20 hover:bg-red-800',
        'ghost' => 'bg-transparent text-stone-700 hover:bg-stone-100',
    ];
    $sizes = [
        'sm' => 'h-9 px-3 text-sm',
        'md' => 'h-11 px-5 text-sm md:text-base',
    ];
    $classes = 'inline-flex items-center justify-center gap-2 rounded-xl font-semibold '
        .'transition-all duration-200 ease-out hover:-translate-y-0.5 active:translate-y-0 active:scale-[0.97] '
        .'disabled:pointer-events-none disabled:opacity-60 '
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
