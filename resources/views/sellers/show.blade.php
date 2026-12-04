@php($profile = $seller->sellerProfile)
<x-app-layout :title="$profile->shop_name">
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-violet-700 to-fuchsia-700 p-6 text-white shadow-xl shadow-violet-700/20 md:p-8">
        <span aria-hidden="true" class="blob -right-10 -top-10 size-60 bg-amber-300 opacity-40"></span>
        <div class="relative flex flex-wrap items-center gap-4 stagger">
            <span class="grid size-20 place-items-center rounded-2xl bg-white/20 text-3xl font-extrabold ring-2 ring-white/40 backdrop-blur">{{ mb_strtoupper(mb_substr($profile->shop_name, 0, 1)) }}</span>
            <div class="min-w-0 space-y-1">
                <h1 class="text-2xl font-extrabold md:text-3xl">{{ $profile->shop_name }}</h1>
                <p class="flex flex-wrap items-center gap-2 text-sm text-white/90">
                    <span class="inline-flex items-center gap-1 font-semibold"><x-icon name="check-badge" class="size-4" /> Terverifikasi</span>
                    @if ($profile->city) <span class="inline-flex items-center gap-1"><x-icon name="map-pin" class="size-4" /> {{ $profile->city->name }}</span> @endif
                </p>
            </div>
        </div>
        @auth
            @if (auth()->id() !== $seller->id)
                @php($following = auth()->user()->following()->whereKey($seller->id)->exists())
                <form method="POST" action="{{ route($following ? 'sellers.unfollow' : 'sellers.follow', $seller) }}" class="relative mt-4">
                    @csrf @if ($following) @method('DELETE') @endif
                    <button class="inline-flex h-11 items-center gap-2 rounded-xl px-5 font-bold shadow-lg transition hover:-translate-y-0.5 active:scale-95 {{ $following ? 'bg-white/20 text-white ring-1 ring-white/50' : 'bg-white text-violet-700' }}">
                        <x-icon name="{{ $following ? 'check' : 'plus' }}" class="size-5" /> {{ $following ? 'Mengikuti' : 'Ikuti' }}
                    </button>
                </form>
            @endif
        @endauth
        <dl class="relative mt-6 grid grid-cols-3 gap-3 text-center">
            <div class="rounded-2xl bg-white/15 p-3 backdrop-blur"><dt class="text-xs text-white/80">Rating</dt><dd class="text-xl font-extrabold">{{ $profile->rating_count ? number_format($profile->rating_avg, 1) : '—' }}</dd></div>
            <div class="rounded-2xl bg-white/15 p-3 backdrop-blur"><dt class="text-xs text-white/80">Ulasan</dt><dd class="text-xl font-extrabold">{{ $profile->rating_count }}</dd></div>
            <div class="rounded-2xl bg-white/15 p-3 backdrop-blur"><dt class="text-xs text-white/80">Trip selesai</dt><dd class="text-xl font-extrabold">{{ $finishedTrips }}</dd></div>
        </dl>
    </section>

    <div class="mt-3 flex justify-end">
        <x-report-button type="user" :id="$seller->id" label="Laporkan penjual" subject="{{ $profile->shop_name }}" />
    </div>

    @if ($profile->bio)
        <p class="mt-4 max-w-2xl text-sm text-stone-700">{{ $profile->bio }}</p>
    @endif

    <section class="mt-8 space-y-4" aria-labelledby="ulasan-penjual">
        <h2 id="ulasan-penjual" class="text-lg font-bold">Ulasan</h2>
        @include('reviews.partials.summary', ['profile' => $profile])
        <nav class="-mx-4 flex gap-2 overflow-x-auto px-4" aria-label="Filter ulasan">
            @foreach (['' => 'Semua', '5' => '5★', '4' => '4★', '3' => '3★', '2' => '2★', '1' => '1★', 'foto' => 'Dengan foto'] as $key => $label)
                <a href="{{ route('sellers.show', [$seller, 'rating' => $key ?: null]) }}#ulasan-penjual"
                    class="shrink-0 rounded-full px-3 py-1.5 text-sm font-semibold transition {{ (string) $filter === (string) $key ? 'bg-gradient-to-r from-amber-500 to-rose-600 text-white' : 'bg-white ring-1 ring-stone-200 hover:-translate-y-0.5' }}">{{ $label }}</a>
            @endforeach
        </nav>
        @forelse ($reviews as $review)
            @include('reviews.partials.card')
        @empty
            <p class="text-sm text-stone-600">Belum ada ulasan untuk filter ini.</p>
        @endforelse
        {{ $reviews->links() }}
    </section>

    <section class="mt-8 space-y-4" aria-labelledby="trip-penjual">
        <h2 id="trip-penjual" class="text-lg font-bold">Trip dari {{ $profile->shop_name }}</h2>
        @if ($trips->isEmpty())
            <x-empty-state icon="calendar" title="Belum ada trip" description="Penjual ini belum mengumumkan trip." />
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 stagger">
                @foreach ($trips as $trip)
                    <x-trip-card :trip="$trip" />
                @endforeach
            </div>
            {{ $trips->links() }}
        @endif
    </section>
</x-app-layout>
