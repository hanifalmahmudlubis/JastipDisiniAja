@props(['name', 'label' => null, 'error' => null, 'hint' => null, 'id' => null])
{{-- Pembungkus field: label selalu terlihat, error & hint terhubung via aria-describedby (DESIGN.md §7). --}}
@php
    $id = $id ?? $name;
    $error = $error ?? ($errors ?? null)?->first(str_replace(['[', ']'], ['.', ''], $name));
@endphp
<div {{ $attributes->only('class')->merge(['class' => 'space-y-1']) }}>
    @if ($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-stone-900">{{ $label }}</label>
    @endif

    {{ $slot }}

    @if ($hint && ! $error)
        <p id="{{ $id }}-hint" class="text-xs text-stone-600">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="flex items-center gap-1 text-xs font-medium text-red-700">
            <x-icon name="exclamation-triangle" class="size-4" />
            {{ $error }}
        </p>
    @endif
</div>
