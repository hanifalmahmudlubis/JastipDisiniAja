@props(['name', 'label', 'accept' => 'image/jpeg,image/png,image/webp', 'maxKb' => null, 'hint' => null, 'multiple' => false, 'required' => false, 'error' => null])
{{-- Upload dengan pratinjau gambar & info ukuran maks (DESIGN.md §3). --}}
@php
    $maxKb = $maxKb ?? \App\Models\Setting::int('upload_max_kb', 2048);
    $key = str_replace(['[]', '[', ']'], ['', '.', ''], $name);
    $error = $error ?? ($errors ?? null)?->first($key) ?? ($errors ?? null)?->first($key.'.*');
    $id = str_replace(['[', ']'], '', $name);
    $maxLabel = $maxKb >= 1024 ? rtrim(rtrim(number_format($maxKb / 1024, 1, ',', ''), '0'), ',').' MB' : $maxKb.' KB';
@endphp
<div x-data="{
        previews: [], tooBig: false,
        pick(e) {
            this.tooBig = [...e.target.files].some(f => f.size > {{ $maxKb }} * 1024);
            this.previews = [...e.target.files].filter(f => f.type.startsWith('image/')).map(f => URL.createObjectURL(f));
        }
    }" {{ $attributes->merge(['class' => 'space-y-2']) }}>
    <label for="{{ $id }}" class="block text-sm font-medium text-stone-900">
        {{ $label }} @unless ($required) <span class="font-normal text-stone-600">(opsional)</span> @endunless
    </label>
    <label for="{{ $id }}" class="flex cursor-pointer items-center gap-3 rounded-lg border border-dashed px-4 py-3 text-sm hover:bg-stone-50 {{ $error ? 'border-red-700' : 'border-stone-300' }}">
        <x-icon name="plus" class="size-5 text-teal-700" />
        <span class="text-stone-700">Pilih {{ $multiple ? 'file' : 'satu file' }} · maks {{ $maxLabel }}{{ $multiple ? ' per file' : '' }}</span>
    </label>
    <input id="{{ $id }}" name="{{ $name }}" type="file" accept="{{ $accept }}" class="sr-only"
        @if ($multiple) multiple @endif @if ($required) required @endif
        x-on:change="pick($event)"
        aria-describedby="{{ $id }}-hint{{ $error ? " {$id}-error" : '' }}">
    <p id="{{ $id }}-hint" class="text-xs text-stone-600">{{ $hint ?? 'Format JPG, PNG, atau WebP.' }}</p>
    <p x-show="tooBig" x-cloak class="text-xs font-medium text-red-700">Ukuran file maks {{ $maxLabel }}. Coba kompres fotonya dulu.</p>
    <div x-show="previews.length" x-cloak class="flex flex-wrap gap-2">
        <template x-for="src in previews" :key="src">
            <img :src="src" alt="Pratinjau" class="size-20 rounded-lg object-cover ring-1 ring-stone-200">
        </template>
    </div>
    @if ($error)
        <p id="{{ $id }}-error" class="flex items-center gap-1 text-xs font-medium text-red-700">
            <x-icon name="exclamation-triangle" class="size-4" /> {{ $error }}
        </p>
    @endif
</div>
