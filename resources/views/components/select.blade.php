@props(['name', 'label' => null, 'error' => null, 'hint' => null, 'options' => [], 'value' => null, 'placeholder' => null, 'id' => null])
@php
    $id = $id ?? $name;
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $error = $error ?? ($errors ?? null)?->first($key);
    $selected = (string) old($key, $value instanceof \BackedEnum ? $value->value : $value);
    $describedBy = $error ? "{$id}-error" : ($hint ? "{$id}-hint" : null);
@endphp
<x-field :name="$name" :id="$id" :label="$label" :error="$error" :hint="$hint">
    <select id="{{ $id }}" name="{{ $name }}"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->merge(['class' => 'block h-11 w-full rounded-lg border-stone-200 bg-white text-sm md:text-base text-stone-900 focus:border-teal-700 focus:ring-teal-700 '.($error ? 'border-red-700' : '')]) }}>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
        {{ $slot }}
    </select>
</x-field>
