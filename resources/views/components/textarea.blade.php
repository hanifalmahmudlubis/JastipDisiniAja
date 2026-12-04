@props(['name', 'label' => null, 'error' => null, 'hint' => null, 'value' => null, 'rows' => 4, 'id' => null])
@php
    $id = $id ?? $name;
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $error = $error ?? ($errors ?? null)?->first($key);
    $describedBy = $error ? "{$id}-error" : ($hint ? "{$id}-hint" : null);
@endphp
<x-field :name="$name" :id="$id" :label="$label" :error="$error" :hint="$hint">
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->merge(['class' => 'block w-full rounded-lg border-ink-200 bg-white text-sm md:text-base text-ink-900 placeholder:text-ink-400 focus:border-ocean-700 focus:ring-ocean-700 '.($error ? 'border-bloom-700' : '')]) }}>{{ old($key, $value) }}</textarea>
</x-field>
