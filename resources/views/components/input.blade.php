@props(['name', 'label' => null, 'error' => null, 'hint' => null, 'type' => 'text', 'value' => null, 'id' => null])
@php
    $id = $id ?? $name;
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $error = $error ?? ($errors ?? null)?->first($key);
    $describedBy = $error ? "{$id}-error" : ($hint ? "{$id}-hint" : null);
@endphp
<x-field :name="$name" :id="$id" :label="$label" :error="$error" :hint="$hint" :class="$attributes->get('wrapper-class')">
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'password' && $type !== 'file') value="{{ old($key, $value) }}" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->except('wrapper-class')->merge(['class' => 'block h-11 w-full rounded-lg border-ink-200 bg-white text-sm md:text-base text-ink-900 placeholder:text-ink-400 focus:border-ocean-700 focus:ring-ocean-700 '.($error ? 'border-bloom-700' : '')]) }} />
</x-field>
