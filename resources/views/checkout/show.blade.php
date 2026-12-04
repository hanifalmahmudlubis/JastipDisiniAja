@php
    $default = old('fulfillment_method', $canPickup ? 'pickup' : 'delivery');
    $total = $group['subtotal'] + $group['fees'];
@endphp
<x-app-layout title="Checkout">
    <a href="{{ route('cart') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-teal-700"><x-icon name="arrow-left" class="size-4" /> Keranjang</a>
    <h1 class="mt-2 text-xl font-bold md:text-2xl">Checkout</h1>
    <p class="text-sm text-stone-600">{{ $trip->title }}</p>

    @if ($group['issues'])
        <div class="mt-4 rounded-2xl border border-red-700/20 bg-red-50 p-4 text-sm text-red-700" role="alert">
            @foreach ($group['issues'] as $issue) <p>{{ $issue }}</p> @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('checkout.store', $trip) }}" class="mt-6 grid gap-6 lg:grid-cols-[1fr_22rem]" novalidate
        x-data="{ method: @js($default) }">
        @csrf
        <div class="space-y-6 stagger">
            {{-- 1. Cara menerima barang (fulfillment picker) --}}
            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                <h2 class="font-bold">1. Cara menerima barang</h2>
                <div class="mt-3 grid gap-3 sm:grid-cols-2" role="radiogroup" aria-label="Cara menerima barang">
                    @if ($canPickup)
                        <label class="relative cursor-pointer rounded-2xl p-4 ring-1 transition-all duration-300"
                            :class="method === 'pickup' ? 'bg-gradient-to-br from-teal-50 to-cyan-50 ring-2 ring-teal-700 -translate-y-0.5 shadow-md' : 'ring-stone-200 hover:ring-teal-700/40'">
                            <input type="radio" name="fulfillment_method" value="pickup" x-model="method" class="sr-only">
                            <span class="grid size-10 place-items-center rounded-xl bg-teal-700 text-white"><x-icon name="building-storefront" class="size-6" /></span>
                            <span class="mt-2 block font-semibold">Ambil di tempat</span>
                            <span class="text-sm font-semibold text-green-700">Gratis</span>
                        </label>
                    @endif
                    @if ($canDeliver)
                        <label class="relative cursor-pointer rounded-2xl p-4 ring-1 transition-all duration-300"
                            :class="method === 'delivery' ? 'bg-gradient-to-br from-violet-50 to-fuchsia-50 ring-2 ring-violet-700 -translate-y-0.5 shadow-md' : 'ring-stone-200 hover:ring-violet-700/40'">
                            <input type="radio" name="fulfillment_method" value="delivery" x-model="method" class="sr-only">
                            <span class="grid size-10 place-items-center rounded-xl bg-violet-700 text-white"><x-icon name="truck" class="size-6" /></span>
                            <span class="mt-2 block font-semibold">Dikirim ke alamat</span>
                            <span class="text-sm text-stone-600">Ongkir diinfokan penjual setelah barang ditimbang</span>
                        </label>
                    @endif
                </div>
                @error('fulfillment_method') <p class="mt-2 text-xs font-medium text-red-700">{{ $message }}</p> @enderror

                @if ($canPickup)
                    <div x-show="method === 'pickup'" x-transition:enter="transition duration-300" x-transition:enter-start="opacity-0 -translate-y-2" class="mt-4 space-y-2">
                        <p class="text-sm font-semibold">Pilih titik ambil</p>
                        @foreach ($trip->pickupPoints as $point)
                            <label class="flex cursor-pointer gap-3 rounded-xl p-3 text-sm ring-1 ring-stone-200 transition has-[:checked]:bg-teal-50 has-[:checked]:ring-teal-700">
                                <input type="radio" name="pickup_point_id" value="{{ $point->id }}" class="mt-0.5 text-teal-700 focus:ring-teal-700"
                                    @checked((string) old('pickup_point_id', $loop->first ? $point->id : null) === (string) $point->id)>
                                <span><span class="font-semibold">{{ $point->name }}</span>
                                    <span class="block text-stone-600">{{ $point->address }}, {{ $point->city->name }}</span>
                                    @if ($point->opening_hours) <span class="block text-xs text-stone-600">Jam: {{ $point->opening_hours }}</span> @endif
                                </span>
                            </label>
                        @endforeach
                        @error('pickup_point_id') <p class="text-xs font-medium text-red-700">{{ $message }}</p> @enderror
                    </div>
                @endif

                @if ($canDeliver)
                    <div x-show="method === 'delivery'" x-cloak x-transition:enter="transition duration-300" x-transition:enter-start="opacity-0 -translate-y-2" class="mt-4 space-y-2">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-semibold">Kirim ke</p>
                            <a href="{{ route('addresses.create', ['redirect' => route('checkout.show', $trip, false)]) }}" class="text-sm font-semibold text-violet-700">+ Alamat baru</a>
                        </div>
                        @forelse ($addresses as $address)
                            <label class="flex cursor-pointer gap-3 rounded-xl p-3 text-sm ring-1 ring-stone-200 transition has-[:checked]:bg-violet-50 has-[:checked]:ring-violet-700">
                                <input type="radio" name="address_id" value="{{ $address->id }}" class="mt-0.5 text-violet-700 focus:ring-violet-700"
                                    @checked((string) old('address_id', $address->is_default ? $address->id : null) === (string) $address->id)>
                                <span><span class="font-semibold">{{ $address->label }} · {{ $address->recipient_name }}</span>
                                    <span class="block text-stone-600">{{ $address->full_address }}, {{ $address->city->name }}</span></span>
                            </label>
                        @empty
                            <p class="text-sm text-stone-600">Belum ada alamat. Tambahkan dulu lewat tautan di atas.</p>
                        @endforelse
                        @error('address_id') <p class="text-xs font-medium text-red-700">{{ $message }}</p> @enderror
                    </div>
                @endif
            </section>

            {{-- 2. Ringkasan item --}}
            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold">2. Barang titipan</h2>
                    <a href="{{ route('cart') }}" class="text-sm font-semibold text-teal-700">Ubah</a>
                </div>
                <ul class="mt-3 divide-y divide-stone-100">
                    @foreach ($group['items'] as $item)
                        <li class="flex justify-between gap-3 py-2 text-sm">
                            <span>{{ $item->product->name }}@if ($item->variant) <span class="text-stone-600">({{ $item->variant }})</span>@endif <span class="text-stone-600">× {{ $item->qty }}</span></span>
                            <x-price :amount="($item->product->estimated_price + $item->product->jastip_fee) * $item->qty" />
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- 3. Catatan --}}
            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                <x-textarea name="note" label="3. Catatan untuk penjual (opsional)" rows="2" maxlength="500" placeholder="Mis. warna cadangan bila habis" />
            </section>
        </div>

        {{-- 4. Rincian biaya --}}
        <aside class="lg:sticky lg:top-20 lg:self-start">
            <div class="overflow-hidden rounded-2xl bg-white shadow-lg ring-1 ring-stone-200 animate-slide-in-right">
                <div class="bg-gradient-to-r from-teal-700 to-cyan-700 px-5 py-3 font-bold text-white">4. Rincian biaya</div>
                <dl class="space-y-2 p-5 text-sm">
                    <div class="flex justify-between"><dt class="text-stone-600">Estimasi barang</dt><dd><x-price :amount="$group['subtotal']" /></dd></div>
                    <div class="flex justify-between"><dt class="text-stone-600">Fee jastip</dt><dd><x-price :amount="$group['fees']" class="text-violet-700" /></dd></div>
                    <div class="flex justify-between"><dt class="text-stone-600">Ongkir</dt><dd x-text="method === 'pickup' ? 'Rp0' : 'menyusul'">-</dd></div>
                    <div class="flex justify-between border-t border-dashed border-stone-200 pt-3 text-base"><dt class="font-bold">Total estimasi</dt><dd><x-price :amount="$total" class="text-lg text-teal-700" /></dd></div>
                    <p class="flex gap-1 pt-1 text-xs text-stone-600"><x-icon name="information-circle" class="size-4 shrink-0" /> Harga final bisa menyesuaikan struk toko.</p>
                </dl>
                <div class="px-5 pb-5">
                    <x-button class="w-full" :disabled="(bool) $group['issues']">Buat Pesanan</x-button>
                </div>
            </div>
        </aside>
    </form>
</x-app-layout>
