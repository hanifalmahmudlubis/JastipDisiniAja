@props(['until', 'compact' => false])
{{--
    Hitung mundur ke batas waktu (DESIGN.md §3). < 24 jam → amber berdenyut; lewat → "Ditutup".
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
    :class="left <= 0 ? 'bg-stone-200 text-stone-700' : (left < 86400000 ? 'bg-amber-400 text-stone-900 animate-pulse' : 'bg-white/90 text-stone-900')"
    {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold tabular-nums shadow-sm']) }}>
    <x-icon name="clock" class="size-4" />
    @unless ($compact) <span x-show="left > 0">Tutup</span> @endunless
    <span x-text="label">{{ \App\Support\Format::datetime($until) }}</span>
</time>
