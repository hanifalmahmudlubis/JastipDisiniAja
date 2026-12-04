@props(['until', 'compact' => false])
{{--
    Stiker kuning batas tutup pesanan (DESIGN.md revisi). < 24 jam → merah muda; lewat → "Ditutup".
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
    :class="left <= 0 ? 'bg-ink-100 text-ink-700' : (left < 86400000 ? 'bg-bloom-400 text-ink-900' : 'bg-sun-400 text-ink-900')"
    {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-md bg-sun-400 px-2 py-1 text-xs font-semibold tabular-nums text-ink-900']) }}>
    <x-icon name="clock" class="size-4" />
    <span x-show="left > 0">{{ $compact ? 'Tutup' : 'Tutup dalam' }}</span>
    <span x-text="label">{{ \App\Support\Format::datetime($until) }}</span>
</time>
