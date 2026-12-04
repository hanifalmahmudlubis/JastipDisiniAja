@props(['name', 'label', 'value' => null, 'size' => 'lg', 'required' => false])
{{-- Input bintang = grup radio (DESIGN.md §7): bisa keyboard ←→, label teks "4 dari 5 bintang". --}}
@php
    $current = (int) old($name, $value);
    $words = [1 => 'Sangat buruk', 2 => 'Buruk', 3 => 'Biasa', 4 => 'Baik', 5 => 'Sangat baik'];
    $iconSize = $size === 'lg' ? 'size-10' : 'size-7';
@endphp
<fieldset x-data="{ value: {{ $current }}, hover: 0 }" {{ $attributes->merge(['class' => 'space-y-1']) }}>
    <legend class="text-sm font-semibold text-stone-900">{{ $label }} @unless ($required) <span class="font-normal text-stone-600">(opsional)</span> @endunless</legend>
    <div class="flex items-center gap-1" x-on:mouseleave="hover = 0">
        @foreach ($words as $star => $word)
            <label class="cursor-pointer" x-on:mouseenter="hover = {{ $star }}">
                <input type="radio" name="{{ $name }}" value="{{ $star }}" x-model.number="value" class="peer sr-only" @checked($current === $star) @if ($required) required @endif>
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"
                    class="{{ $iconSize }} transition-all duration-200 peer-focus-visible:rounded peer-focus-visible:ring-2 peer-focus-visible:ring-teal-700"
                    :class="(hover || value) >= {{ $star }} ? 'text-amber-500 scale-110 drop-shadow' : 'text-stone-300 hover:scale-105'">
                    <path d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" />
                </svg>
                <span class="sr-only">{{ $star }} dari 5 bintang ({{ $word }})</span>
            </label>
        @endforeach
        <span class="ml-2 text-sm font-semibold text-stone-700" x-text="@js($words)[hover || value] ?? ''" aria-hidden="true"></span>
    </div>
    @error($name) <p class="text-xs font-medium text-red-700">{{ $message }}</p> @enderror
</fieldset>
