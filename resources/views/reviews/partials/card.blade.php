{{-- Kartu ulasan + balasan penjual (indent, latar stone-50). Teks selalu di-escape. --}}
<article class="space-y-2 rounded-xl bg-white p-4 border border-ink-200">
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <span class="grid size-9 place-items-center rounded-full bg-gradient-to-br {{ \App\Support\Palette::gradient($review->displayName()) }} text-sm font-bold text-white">{{ mb_strtoupper(mb_substr($review->displayName(), 0, 1)) }}</span>
            <div>
                <p class="text-sm font-semibold">{{ $review->displayName() }}</p>
                <x-rating-stars :value="$review->rating" />
            </div>
        </div>
        <span class="flex items-center gap-1 text-xs text-ink-500">
            {{ \App\Support\Format::date($review->created_at) }}
            <x-report-button type="review" :id="$review->id" label="" subject="Ulasan dari {{ $review->displayName() }}" aria-label="Laporkan ulasan" />
        </span>
    </div>
    @if ($review->tags)
        <div class="flex flex-wrap gap-1">
            @foreach ($review->tags as $tag) <span class="rounded-full bg-ocean-50 px-2 py-0.5 text-xs font-semibold text-ocean-800">{{ $tag }}</span> @endforeach
        </div>
    @endif
    @if ($review->comment) <p class="whitespace-pre-line text-sm text-ink-800">{{ $review->comment }}</p> @endif
    @if ($review->photos->isNotEmpty())
        <div class="flex gap-2">
            @foreach ($review->photos as $photo)
                <img src="{{ Storage::disk('public')->url($photo->path) }}" alt="Foto ulasan" loading="lazy" class="size-20 rounded-xl object-cover transition ">
            @endforeach
        </div>
    @endif
    @if ($review->seller_reply)
        <div class="ml-6 rounded-xl bg-ink-50 p-3 text-sm">
            <p class="text-xs font-semibold text-bloom-700">Balasan penjual</p>
            <p class="whitespace-pre-line">{{ $review->seller_reply }}</p>
        </div>
    @endif
    {{ $slot ?? '' }}
</article>
