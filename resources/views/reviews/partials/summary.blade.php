{{-- Ringkasan rating: angka besar + bar distribusi 5→1 beranimasi + rata-rata aspek (DESIGN.md §5.5). --}}
@php
    $total = max(1, array_sum($summary['distribution']));
@endphp
<div class="grid gap-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:grid-cols-[10rem_1fr]">
    <div class="text-center">
        <p class="text-5xl font-extrabold text-gradient">{{ $profile->rating_count ? number_format($profile->rating_avg, 1) : '—' }}</p>
        <x-rating-stars :value="$profile->rating_avg" class="mt-1 justify-center" />
        <p class="text-sm text-stone-600">{{ $profile->rating_count }} ulasan</p>
    </div>
    <div class="space-y-1.5" x-data="{ shown: false }" x-intersect.once="shown = true">
        @foreach ($summary['distribution'] as $star => $count)
            <div class="flex items-center gap-2 text-sm">
                <span class="w-6 tabular-nums">{{ $star }}★</span>
                <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-stone-100">
                    <div class="h-full rounded-full bg-gradient-to-r from-amber-400 to-rose-500 transition-all duration-1000 ease-out"
                        :style="shown ? 'width: {{ round($count / $total * 100) }}%' : 'width: 0%'"></div>
                </div>
                <span class="w-8 text-right tabular-nums text-stone-600">{{ $count }}</span>
            </div>
        @endforeach
        <div class="grid grid-cols-2 gap-2 pt-3 text-xs">
            @foreach ($summary['aspects'] as $aspect => $avg)
                @if ($avg)
                    <div class="rounded-xl bg-stone-50 px-3 py-2"><span class="text-stone-600">{{ $aspect }}</span> <span class="float-right font-bold">{{ number_format((float) $avg, 1) }}</span></div>
                @endif
            @endforeach
        </div>
    </div>
</div>
