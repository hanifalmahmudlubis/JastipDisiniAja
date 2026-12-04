<x-layouts.seller title="Ulasan">
    <h1 class="text-xl font-bold md:text-2xl">Ulasan pembeli</h1>
    @include('reviews.partials.summary')

    @if ($reviews->isEmpty())
        <x-empty-state icon="star" title="Belum ada ulasan" description="Ulasan muncul setelah pembeli menerima pesanan." />
    @else
        <div class="space-y-3">
            @foreach ($reviews as $review)
                @include('reviews.partials.card')
                @can('reply', $review)
                    <form method="POST" action="{{ route('seller.reviews.reply', $review) }}" class="-mt-2 ml-6 flex gap-2" x-data="{ open: false }">
                        @csrf
                        <x-button type="button" variant="ghost" size="sm" x-show="!open" x-on:click="open = true">Balas</x-button>
                        <div x-show="open" x-cloak x-transition class="flex flex-1 gap-2">
                            <label for="reply-{{ $review->id }}" class="sr-only">Balasan</label>
                            <input id="reply-{{ $review->id }}" name="reply" maxlength="1000" required class="h-10 flex-1 rounded-xl border-stone-200 text-sm focus:border-teal-700 focus:ring-teal-700" placeholder="Tulis balasan (hanya sekali)">
                            <x-button size="sm">Kirim</x-button>
                        </div>
                    </form>
                @endcan
            @endforeach
        </div>
        {{ $reviews->links() }}
    @endif
</x-layouts.seller>
