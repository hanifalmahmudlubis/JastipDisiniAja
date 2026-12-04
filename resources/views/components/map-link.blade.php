@props(['point'])
{{-- Tautan ke OpenStreetMap dari koordinat titik ambil (tanpa library peta). --}}
@if ($point && $point->latitude !== null && $point->longitude !== null)
    <a href="https://www.openstreetmap.org/?mlat={{ $point->latitude }}&mlon={{ $point->longitude }}#map=17/{{ $point->latitude }}/{{ $point->longitude }}"
        target="_blank" rel="noopener noreferrer"
        {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 font-semibold underline']) }}>
        <x-icon name="map-pin" class="size-4" /> Lihat di peta
    </a>
@endif
