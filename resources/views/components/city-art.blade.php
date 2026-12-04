@props(['city' => null])
{{--
    Ilustrasi ikon kota (SVG buatan sendiri, tanpa layanan berbayar) — DESIGN.md revisi 7.
    Bandung = Gedung Sate, Jakarta = Monas, Yogyakarta = Tugu, Bali = candi bentar, Medan = Istana Maimun,
    Surabaya = Tugu Pahlawan, lainnya = koper & pesawat. Garis mengikuti currentColor.
--}}
@php
    $name = mb_strtolower(\App\Support\Palette::shortCity($city));
    $kind = match (true) {
        str_starts_with($name, 'bandung') => 'bandung',
        str_starts_with($name, 'jakarta') => 'jakarta',
        str_starts_with($name, 'yogya') || str_starts_with($name, 'jogja') || str_starts_with($name, 'sleman') => 'jogja',
        str_starts_with($name, 'denpasar') || str_starts_with($name, 'badung') || str_starts_with($name, 'gianyar') || str_starts_with($name, 'bali') => 'bali',
        str_starts_with($name, 'medan') => 'medan',
        str_starts_with($name, 'surabaya') => 'surabaya',
        default => 'travel',
    };
    $landmark = [
        'bandung' => 'Gedung Sate', 'jakarta' => 'Monas', 'jogja' => 'Tugu Jogja', 'bali' => 'Candi bentar',
        'medan' => 'Istana Maimun', 'surabaya' => 'Tugu Pahlawan', 'travel' => 'Koper & pesawat',
    ][$kind];
    // Foto asli (revisi 8): letakkan public/images/cities/{bandung|jakarta|jogja|bali|medan|surabaya|travel}.jpg|webp|png.
    $photo = collect(['webp', 'jpg', 'jpeg', 'png'])
        ->map(fn ($ext) => "images/cities/{$kind}.{$ext}")
        ->first(fn ($path) => file_exists(public_path($path)));
    $label = 'Ilustrasi '.($city ? \App\Support\Palette::shortCity($city) : 'perjalanan').' ('.$landmark.')';
@endphp
@if ($photo)
    <img src="{{ asset($photo) }}" alt="Foto {{ $city ? \App\Support\Palette::shortCity($city) : 'perjalanan' }} ({{ $landmark }})" loading="lazy"
        {{ $attributes->merge(['class' => 'object-cover']) }}>
@else
<svg viewBox="0 0 240 160" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"
    role="img" aria-label="Ilustrasi {{ $city ? \App\Support\Palette::shortCity($city) : 'perjalanan' }} ({{ $landmark }})"
    {{ $attributes->merge(['class' => 'text-ink-900']) }}>
    {{-- Langit: matahari & awan --}}
    <circle cx="196" cy="36" r="15" class="fill-sun-300" stroke="none" />
    <path d="M26 50h30a8 8 0 0 0-8-10 11 11 0 0 0-20 4 6 6 0 0 0-2 6Z" class="fill-white" />
    <path d="M150 28h22a6 6 0 0 0-6-7 8 8 0 0 0-14 3 5 5 0 0 0-2 4Z" class="fill-white" />
    <path d="M12 140h216" />

    @switch($kind)
        @case('bandung')
            {{-- Gedung Sate --}}
            <rect x="28" y="100" width="184" height="40" class="fill-white" />
            <path d="M22 100h196l-10-10H32Z" class="fill-sun-300" />
            @foreach ([40, 56, 72, 156, 172, 188] as $x)
                <rect x="{{ $x }}" y="110" width="9" height="18" rx="1" />
            @endforeach
            <rect x="92" y="84" width="56" height="56" class="fill-white" />
            <path d="M106 140v-20a14 14 0 0 1 28 0v20" class="fill-sun-200" />
            <path d="M86 84h68l-12-12H98Z" class="fill-sun-300" />
            <path d="M100 72h40l-9-10h-22Z" class="fill-sun-300" />
            <path d="M111 62h18l-9-10Z" class="fill-sun-300" />
            <path d="M120 52V16" />
            @foreach ([20, 26, 32, 38, 44] as $y)
                <circle cx="120" cy="{{ $y }}" r="2.6" class="fill-ink-900" stroke="none" />
            @endforeach
            @break

        @case('jakarta')
            {{-- Monas --}}
            <path d="M58 140h124v-10H58Z" class="fill-sun-300" />
            <path d="M74 130l14-18h64l14 18Z" class="fill-white" />
            <path d="M112 112l3-72h10l3 72Z" class="fill-white" />
            <path d="M110 40h20l-4-7h-12Z" class="fill-sun-300" />
            <path d="M120 33c-7-6-4-13 0-20 4 7 7 14 0 20Z" class="fill-sun-400" />
            @break

        @case('jogja')
            {{-- Tugu Jogja --}}
            <path d="M82 140h76v-8H82Z" class="fill-sun-300" />
            <path d="M96 132h48v-16H96Z" class="fill-white" />
            <path d="M104 116h32v-10h-32Z" class="fill-sun-300" />
            <path d="M108 106l4-54h16l4 54Z" class="fill-white" />
            <path d="M110 86h20M111 70h18" />
            <path d="M112 52h16l-8-28Z" class="fill-sun-400" />
            <circle cx="120" cy="22" r="3" class="fill-ink-900" stroke="none" />
            @break

        @case('bali')
            {{-- Candi bentar --}}
            <path d="M58 140V112h6V94h6V78h6V62h8V46h8V34h22v106Z" class="fill-white" />
            <path d="M182 140V112h-6V94h-6V78h-6V62h-8V46h-8V34h-22v106Z" class="fill-white" />
            <path d="M64 112h50M70 94h44M76 78h38M134 112h42M126 94h44M126 78h38" class="opacity-60" />
            <path d="M98 140h44v-6H98Z" class="fill-sun-300" />
            <path d="M36 140c0-14 6-22 10-26 4 4 10 12 10 26" class="fill-sun-200" />
            <path d="M184 140c0-14 6-22 10-26 4 4 10 12 10 26" class="fill-sun-200" />
            @break

        @case('medan')
            {{-- Istana Maimun --}}
            <rect x="36" y="100" width="168" height="40" class="fill-white" />
            <path d="M30 100h180l-8-10H38Z" class="fill-sun-300" />
            @foreach ([50, 72, 156, 178] as $x)
                <path d="M{{ $x }} 130v-14a6 6 0 0 1 12 0v14" />
            @endforeach
            <rect x="96" y="80" width="48" height="60" class="fill-white" />
            <path d="M106 140v-18a14 14 0 0 1 28 0v18" class="fill-sun-200" />
            <path d="M98 80c0-18 11-27 22-35 11 8 22 17 22 35Z" class="fill-sun-400" />
            <path d="M120 45V30" />
            <circle cx="120" cy="28" r="2.6" class="fill-ink-900" stroke="none" />
            @break

        @case('surabaya')
            {{-- Tugu Pahlawan --}}
            <path d="M70 140h100v-8H70Z" class="fill-sun-300" />
            <path d="M90 132h60v-6H90Z" class="fill-white" />
            <path d="M107 126l7-98h12l7 98Z" class="fill-white" />
            <path d="M108 108h24M109 90h22M111 72h18M112 54h16" />
            @break

        @default
            {{-- Koper & pesawat --}}
            <rect x="82" y="72" width="76" height="60" rx="8" class="fill-white" />
            <path d="M104 72V62a6 6 0 0 1 6-6h20a6 6 0 0 1 6 6v10" />
            <path d="M82 94h76" />
            <rect x="114" y="88" width="12" height="12" rx="2" class="fill-sun-300" />
            <circle cx="96" cy="136" r="4" class="fill-white" />
            <circle cx="144" cy="136" r="4" class="fill-white" />
            <path d="M48 70l18-4 10-16 5 2-5 13 13-3 4-5 4 1-3 7 1 7-4 1-4-4-13 3 8 11-4 3-14-12-17 4Z" class="fill-sun-300" />
    @endswitch
</svg>
@endif
