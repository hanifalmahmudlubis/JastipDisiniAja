@props(['code'])
{{-- Kode ambil besar + tombol salin (DESIGN.md §3). Hanya dirender di halaman pembeli. --}}
<div x-data="{ copied: false }" {{ $attributes->merge(['class' => 'flex flex-col items-center gap-3 rounded-2xl bg-white/90 p-5 text-center shadow-inner']) }}>
    <p class="text-sm font-semibold text-stone-600">Tunjukkan kode ini ke penjual saat mengambil barang</p>
    <p class="font-mono text-4xl font-extrabold tracking-[0.4em] text-stone-900 md:text-5xl" aria-label="Kode ambil {{ implode(' ', str_split($code)) }}">{{ $code }}</p>
    <button type="button" x-on:click="navigator.clipboard.writeText(@js($code)); copied = true; setTimeout(() => copied = false, 2000)"
        class="rounded-lg px-3 py-1.5 text-sm font-semibold text-violet-700 ring-1 ring-violet-700/40 transition active:scale-95">
        <span x-show="!copied">Salin kode</span><span x-show="copied" x-cloak class="text-green-700">Tersalin ✓</span>
    </button>
    <p class="text-xs text-stone-600">Jangan bagikan kode sebelum barang ada di tanganmu.</p>
</div>
