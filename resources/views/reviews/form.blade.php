@php
    $isDelivery = $order->fulfillment_method === \App\Enums\FulfillmentMethod::Delivery;
    $selectedTags = old('tags', $review->tags ?? []);
@endphp
<x-app-layout :title="$review->exists ? 'Ubah ulasan' : 'Beri ulasan'">
    <a href="{{ route('orders.show', $order) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-teal-700"><x-icon name="arrow-left" class="size-4" /> {{ $order->code }}</a>

    <form method="POST" enctype="multipart/form-data" novalidate
        action="{{ $review->exists ? route('orders.review.update', $order) : route('orders.review.store', $order) }}"
        class="mx-auto mt-4 max-w-xl space-y-6 overflow-hidden rounded-3xl bg-white shadow-xl ring-1 ring-stone-200"
        x-data="{ rating: {{ (int) old('rating', $review->rating) }} }" x-on:change="rating = Number(new FormData($el).get('rating') || 0)">
        @csrf
        @if ($review->exists) @method('PUT') @endif

        <div class="bg-gradient-to-r from-amber-400 via-orange-400 to-rose-500 px-6 py-5 text-stone-900">
            <h1 class="text-xl font-extrabold">Bagaimana pesananmu?</h1>
            <p class="text-sm">{{ $order->seller->sellerProfile?->shop_name }} · {{ $order->items->pluck('product_name_snapshot')->join(', ') }}</p>
        </div>

        <div class="space-y-6 px-6 pb-6">
            <x-star-input name="rating" label="Penilaian keseluruhan" :value="$review->rating" required />

            <details class="group rounded-2xl bg-stone-50 p-4" @if ($review->rating_accuracy) open @endif>
                <summary class="cursor-pointer text-sm font-semibold">Detail per aspek</summary>
                <div class="mt-4 grid gap-4">
                    <x-star-input name="rating_accuracy" label="Kesesuaian barang" :value="$review->rating_accuracy" size="sm" />
                    <x-star-input name="rating_communication" label="Komunikasi" :value="$review->rating_communication" size="sm" />
                    <x-star-input name="rating_timeliness" label="Ketepatan waktu" :value="$review->rating_timeliness" size="sm" />
                    @if ($isDelivery)
                        <x-star-input name="rating_packaging" label="Pengemasan" :value="$review->rating_packaging" size="sm" />
                    @endif
                </div>
            </details>

            <fieldset>
                <legend class="text-sm font-semibold">Tag cepat</legend>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($tags as $tag)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="tags[]" value="{{ $tag }}" class="peer sr-only" @checked(in_array($tag, $selectedTags, true))>
                            <span class="inline-block rounded-full px-3 py-1.5 text-sm font-semibold ring-1 ring-stone-200 transition peer-checked:scale-105 peer-checked:bg-gradient-to-r peer-checked:from-teal-700 peer-checked:to-cyan-700 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-teal-700">{{ $tag }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div>
                <x-textarea name="comment" label="Tulis ulasan" :value="$review->comment" rows="4" maxlength="1000"
                    placeholder="Ceritakan barang, komunikasi, dan pengirimannya." />
                <p x-show="rating > 0 && rating <= 2" x-cloak x-transition class="mt-1 text-xs font-semibold text-rose-700">Wajib diisi untuk bintang 1–2 supaya penjual tahu masalahnya.</p>
            </div>

            @unless ($review->exists)
                <x-file-upload name="photos[]" label="Foto (maks 3)" multiple />
            @endunless

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_anonymous" value="1" class="rounded border-stone-300 text-teal-700 focus:ring-teal-700" @checked(old('is_anonymous', $review->is_anonymous))>
                Sembunyikan nama saya (tampil tersamar)
            </label>

            <x-button class="w-full" variant="accent">{{ $review->exists ? 'Simpan perubahan' : 'Kirim Ulasan' }}</x-button>
            @if ($review->exists) <p class="text-center text-xs text-stone-600">Ulasan hanya bisa diubah sekali.</p> @endif
        </div>
    </form>
</x-app-layout>
