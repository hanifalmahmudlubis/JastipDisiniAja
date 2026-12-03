@props(['name', 'label' => null])
{{-- Heroicons outline 24px. Tanpa label → dekoratif (aria-hidden); dengan label → aria-label (DESIGN.md §2.5). --}}
<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"
    @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif
    {{ $attributes->merge(['class' => 'size-6 shrink-0']) }}>
    <path stroke-linecap="round" stroke-linejoin="round" d="{{ \App\Support\Icon::path($name) }}" />
</svg>
