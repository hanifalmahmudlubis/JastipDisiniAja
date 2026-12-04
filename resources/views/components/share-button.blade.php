@props(['url', 'title' => null])
{{-- Bagikan: Web Share API di HP, fallback salin tautan (desain §6). --}}
<button type="button"
    x-data="{ copied: false }"
    x-on:click="
        const data = { title: @js($title), url: @js($url) };
        if (navigator.share) { navigator.share(data).catch(() => {}); return; }
        navigator.clipboard?.writeText(data.url).then(() => { copied = true; setTimeout(() => copied = false, 2000) });
    "
    {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full bg-white/15 px-3 py-1 text-sm font-semibold ring-1 ring-white/30 backdrop-blur transition hover:-translate-y-0.5 hover:bg-white/25 active:scale-95']) }}>
    <x-icon name="share" class="size-4" />
    <span x-show="! copied">Bagikan</span>
    <span x-show="copied" x-cloak role="status">Tautan disalin</span>
</button>
