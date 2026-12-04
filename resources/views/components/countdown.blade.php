@props(['until', 'compact' => false])
{{--
    Batas tutup pesanan (DESIGN.md revisi 5): teks kecil di atas pasir; < 24 jam → karat; lewat → "Ditutup".
    Waktu dikirim sebagai ISO UTC; perhitungan di browser.
--}}
@php($iso = $until->copy()->utc()->format('Y-m-d\TH:i:s\Z'))
<time datetime="{{ $iso }}"
    x-data="{
        end: new Date(@js($iso)).getTime(), left: 0,
        tick() { this.left = Math.max(0, this.end - Date.now()) },
        pad(n) { return String(n).padStart(2, '0') },
        get label() {
            if (this.left <= 0) return 'Ditutup';
            const s = Math.floor(this.left / 1000), d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60), sec = s % 60;
            return d > 0 ? `${d} hari ${h} jam` : `${this.pad(h)}:${this.pad(m)}:${this.pad(sec)}`;
        },
    }"
    x-init="tick(); setInterval(() => tick(), 1000)"
    :class="left <= 0 ? 'bg-ink-100 text-ink-600' : (left < 86400000 ? 'bg-bloom-50 text-bloom-700' : 'bg-white text-ink-900')"
    {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-1 text-xs font-medium tabular-nums text-ink-900']) }}>
    <x-icon name="clock" class="size-3.5" />
    <span x-show="left > 0">{{ $compact ? 'Tutup' : 'Tutup dalam' }}</span>
    <span x-text="label" class="font-medium">{{ \App\Support\Format::datetime($until) }}</span>
</time>
