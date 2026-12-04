@props(['id' => null])
{{-- Judul seksi bergaya referensi: huruf kapital tipis berjarak lebar, garis emas di kiri-kanan (DESIGN.md revisi 8). --}}
<div {{ $attributes->merge(['class' => 'flex items-center justify-center gap-5']) }}>
    <span class="h-px w-12 bg-gold-500 sm:w-24 md:w-40" aria-hidden="true"></span>
    <h2 @if ($id) id="{{ $id }}" @endif class="text-center font-display text-lg font-normal uppercase tracking-[0.28em] text-ink-900 md:text-2xl">{{ $slot }}</h2>
    <span class="h-px w-12 bg-gold-500 sm:w-24 md:w-40" aria-hidden="true"></span>
</div>
