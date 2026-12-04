<div class="space-y-6">
    @forelse ($groups as $group)
        @php($trip = $group['trip'])
        <section wire:key="trip-{{ $trip->id }}" class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-200 animate-fade-up">
            <header class="flex flex-wrap items-center justify-between gap-2 bg-gradient-to-r {{ \App\Support\Palette::gradient($trip->destinationCity?->name ?? '') }} px-4 py-3 text-white">
                <div class="min-w-0">
                    <p class="truncate font-bold">{{ $trip->title }}</p>
                    <p class="text-xs text-white/90">{{ \App\Support\Palette::shortCity($trip->originCity?->name) }} → {{ \App\Support\Palette::shortCity($trip->destinationCity?->name) }}</p>
                </div>
                @if ($trip->status === \App\Enums\TripStatus::Open)
                    <x-countdown :until="$trip->close_order_at" />
                @endif
            </header>

            @if ($group['issues'])
                <div class="border-b border-red-700/10 bg-red-50 px-4 py-3 text-sm text-red-700 animate-slide-in-left" role="alert">
                    @foreach ($group['issues'] as $issue) <p>{{ $issue }}</p> @endforeach
                </div>
            @endif

            <ul class="divide-y divide-stone-100">
                @foreach ($group['items'] as $item)
                    <li wire:key="item-{{ $item->id }}" class="flex items-center gap-3 p-4 transition hover:bg-stone-50">
                        @if ($image = $item->product->images->first())
                            <img src="{{ Storage::disk('public')->url($image->path) }}" alt="{{ $item->product->name }}" class="size-16 rounded-xl object-cover">
                        @else
                            <span class="grid size-16 place-items-center rounded-xl bg-gradient-to-br from-teal-50 to-violet-50 text-violet-700/60"><x-icon name="shopping-bag" class="size-7" /></span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold">{{ $item->product->name }}</p>
                            @if ($item->variant) <p class="text-xs text-stone-600">Varian: {{ $item->variant }}</p> @endif
                            <p class="text-sm"><x-price :amount="$item->product->estimated_price" class="font-semibold" /> <span class="text-stone-600">+ fee</span> <x-price :amount="$item->product->jastip_fee" class="font-semibold text-violet-700" /></p>
                        </div>
                        <div class="flex items-center gap-1" x-data="{ qty: {{ $item->qty }} }">
                            <button type="button" class="grid size-9 place-items-center rounded-lg ring-1 ring-stone-200 hover:bg-stone-100 active:scale-90"
                                x-on:click="if (qty > 1) { qty--; $wire.updateQty({{ $item->id }}, qty) }" aria-label="Kurangi">−</button>
                            <span class="w-8 text-center font-semibold tabular-nums" x-text="qty">{{ $item->qty }}</span>
                            <button type="button" class="grid size-9 place-items-center rounded-lg ring-1 ring-stone-200 hover:bg-stone-100 active:scale-90"
                                x-on:click="qty++; $wire.updateQty({{ $item->id }}, qty)" aria-label="Tambah">+</button>
                            <button type="button" wire:click="remove({{ $item->id }})" class="ml-1 grid size-9 place-items-center rounded-lg text-red-700 hover:bg-red-50">
                                <x-icon name="x-mark" class="size-5" label="Hapus {{ $item->product->name }}" />
                            </button>
                        </div>
                    </li>
                @endforeach
            </ul>

            <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-dashed border-stone-200 bg-stone-50/60 px-4 py-3">
                <p class="text-sm text-stone-600">Estimasi
                    <x-price :amount="$group['subtotal'] + $group['fees']" class="text-lg text-stone-900" />
                    <span class="block text-xs">barang <x-price :amount="$group['subtotal']" class="font-normal" /> + fee <x-price :amount="$group['fees']" class="font-normal" />, ongkir menyusul</span>
                </p>
                @if ($group['issues'])
                    <x-button type="button" disabled>Checkout</x-button>
                @else
                    <x-button :href="route('checkout.show', $trip)">Checkout</x-button>
                @endif
            </footer>
        </section>
    @empty
        <x-empty-state icon="shopping-bag" title="Keranjang masih kosong"
            description="Cari trip ke kota tujuanmu lalu tekan tombol Titip pada barang yang kamu mau."
            action-label="Cari trip" :action-href="route('trips.index')" />
    @endforelse
</div>
