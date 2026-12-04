<x-app-layout :title="$product->name">
    <a href="{{ route('trips.show', $trip) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-ocean-700">
        <x-icon name="arrow-left" class="size-4" /> {{ $trip->title }}
    </a>

    <div class="mt-4 grid gap-6 md:grid-cols-2">
        {{-- Galeri geser --}}
        <div x-data="{ i: 0, n: {{ max(1, $product->images->count()) }} }" class="space-y-3 ">
            <div class="relative aspect-square overflow-hidden rounded-[20px] bg-ocean-50 border border-ink-200">
                @forelse ($product->images as $index => $image)
                    <img src="{{ Storage::disk('public')->url($image->path) }}" alt="{{ $product->name }} foto {{ $index + 1 }}"
                        x-show="i === {{ $index }}"
                        x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 translate-x-6" x-transition:enter-end="opacity-100 translate-x-0"
                        class="absolute inset-0 size-full object-cover">
                @empty
                    <span class="grid size-full place-items-center text-bloom-700/60"><x-icon name="shopping-bag" class="size-16" /></span>
                @endforelse
            </div>
            @if ($product->images->count() > 1)
                <div class="flex gap-2">
                    @foreach ($product->images as $index => $image)
                        <button type="button" x-on:click="i = {{ $index }}" :class="i === {{ $index }} ? 'ring-2 ring-ocean-700 scale-105' : 'ring-1 ring-ink-200 opacity-70'"
                            class="size-16 overflow-hidden rounded-xl transition">
                            <img src="{{ Storage::disk('public')->url($image->path) }}" alt="Pilih foto {{ $index + 1 }}" class="size-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="space-y-4 ">
            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ \App\Support\Palette::chip($product->category->name) }}">{{ $product->category->name }}</span>
            <h1 class="text-2xl font-extrabold tracking-tight md:text-3xl">{{ $product->name }}</h1>
            <x-report-button type="product" :id="$product->id" label="Laporkan produk" :subject="$product->name" />
            <div class="rounded-xl bg-white p-4 border border-ink-200">
                <p class="text-sm text-ink-600">Estimasi harga barang</p>
                <x-price :amount="$product->estimated_price" class="text-2xl text-ink-900" />
                <p class="mt-1 text-sm text-ink-600">+ fee jastip <x-price :amount="$product->jastip_fee" class="text-bloom-700" /> per item</p>
                <p class="mt-3 flex items-center gap-2 text-sm">
                    @if ($product->remainingQuota() > 0)
                        <span class="rounded-full bg-ocean-50 px-2.5 py-0.5 font-semibold text-ocean-700">Sisa {{ $product->remainingQuota() }} dari {{ $product->quota }}</span>
                    @else
                        <span class="rounded-full bg-ink-100 px-2.5 py-0.5 font-semibold text-ink-700">Kuota habis</span>
                    @endif
                    @if ($product->weight_gram) <span class="text-ink-600">± {{ $product->weight_gram }} gram</span> @endif
                </p>
            </div>
            @if ($product->variantOptions())
                <div>
                    <p class="text-sm font-semibold">Varian</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($product->variantOptions() as $variant)
                            <span class="rounded-xl bg-white px-3 py-1.5 text-sm font-medium ring-1 ring-ink-200">{{ $variant }}</span>
                        @endforeach
                    </div>
                </div>
            @endif
            @if ($product->description) <p class="whitespace-pre-line text-sm text-ink-700">{{ $product->description }}</p> @endif
            @if ($product->note)
                <p class="flex gap-2 rounded-xl bg-sun-50 p-3 text-sm text-sun-800"><x-icon name="information-circle" class="size-5 shrink-0" /> {{ $product->note }}</p>
            @endif
            <x-seller-badge :seller="$trip->seller" />
        </div>
    </div>
</x-app-layout>
