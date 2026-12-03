@php
    $locked = $locked ?? false;
    $closeLocal = old('close_order_at', $trip->close_order_at ? \App\Support\Format::toLocal($trip->close_order_at)->format('Y-m-d\TH:i') : null);
    $selectedMethods = old('shipping_methods', $trip->shipping_methods ?? []);
    $selectedPoints = old('pickup_point_ids', $trip->exists ? $trip->pickupPoints->pluck('id')->all() : []);
@endphp

@csrf
@if ($locked)
    <div class="rounded-xl border border-amber-700/20 bg-amber-50 p-4 text-sm text-amber-700">
        Trip ini sudah punya pesanan. Kota, tanggal, kuota, dan metode terkunci. Kamu masih bisa mengubah judul, deskripsi, kebijakan fee, sampul, dan memperpanjang waktu tutup order.
    </div>
@endif

<fieldset class="space-y-4" @disabled(false)>
    <legend class="text-base font-semibold">Perjalanan</legend>
    <x-input name="title" label="Judul trip" :value="$trip->title" required maxlength="120" placeholder="Jastip Bandung — FO & oleh-oleh" />
    <div class="grid gap-4 sm:grid-cols-2">
        <x-select name="origin_city_id" label="Kota asal" :options="$cities" :value="$trip->origin_city_id" placeholder="Pilih kota" required :disabled="$locked" />
        <x-select name="destination_city_id" label="Kota tujuan (tempat belanja)" :options="$cities" :value="$trip->destination_city_id" placeholder="Pilih kota" required :disabled="$locked" />
        <x-input name="depart_date" type="date" label="Tanggal berangkat" :value="$trip->depart_date?->toDateString()" required :disabled="$locked" />
        <x-input name="return_date" type="date" label="Tanggal pulang" :value="$trip->return_date?->toDateString()" required :disabled="$locked" />
        <x-input name="close_order_at" type="datetime-local" label="Tutup order (WIB)" :value="$closeLocal" required
            hint="Paling lambat di hari keberangkatan." />
        <x-input name="estimated_arrival_date" type="date" label="Estimasi barang sampai" :value="$trip->estimated_arrival_date?->toDateString()" required :disabled="$locked" />
    </div>
    @if ($locked)
        {{-- Field terkunci tetap dikirim agar validasi lolos; server mengabaikan perubahannya. --}}
        @foreach (['origin_city_id', 'destination_city_id', 'quota_orders', 'quota_weight_gram'] as $field)
            <input type="hidden" name="{{ $field }}" value="{{ $trip->getAttribute($field) }}">
        @endforeach
        @foreach (['depart_date', 'return_date', 'estimated_arrival_date'] as $field)
            <input type="hidden" name="{{ $field }}" value="{{ $trip->getAttribute($field)?->toDateString() }}">
        @endforeach
    @endif
</fieldset>

<fieldset class="space-y-4">
    <legend class="text-base font-semibold">Kuota & penerimaan barang</legend>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-input name="quota_orders" type="number" min="1" label="Kuota pesanan (opsional)" :value="$trip->quota_orders" :disabled="$locked"
            hint="Kosongkan bila tidak dibatasi." />
        <x-input name="quota_weight_gram" type="number" min="100" step="100" label="Kuota berat dalam gram (opsional)" :value="$trip->quota_weight_gram" :disabled="$locked"
            hint="Mis. 20000 untuk 20 kg bagasi." />
    </div>

    <div class="space-y-2" x-data="{ pickup: @js(in_array('pickup', $selectedMethods, true)) }">
        <p class="text-sm font-medium">Cara pembeli menerima barang</p>
        <div class="grid gap-2 sm:grid-cols-3">
            @foreach ($methods as $value => $label)
                <label class="flex h-11 items-center gap-2 rounded-lg px-3 text-sm ring-1 ring-stone-200 has-[:checked]:bg-teal-50 has-[:checked]:ring-teal-700">
                    <input type="checkbox" name="shipping_methods[]" value="{{ $value }}" class="rounded border-stone-300 text-teal-700 focus:ring-teal-700"
                        @checked(in_array($value, $selectedMethods, true)) @disabled($locked)
                        @if ($value === 'pickup') x-on:change="pickup = $event.target.checked" @endif>
                    {{ $label }}
                </label>
            @endforeach
        </div>
        @if ($locked)
            @foreach ($selectedMethods as $method)
                <input type="hidden" name="shipping_methods[]" value="{{ $method }}">
            @endforeach
        @endif
        @error('shipping_methods') <p class="text-xs font-medium text-red-700">{{ $message }}</p> @enderror

        <div x-show="pickup" x-cloak class="space-y-2 rounded-lg bg-stone-50 p-3">
            <p class="text-sm font-medium">Titik ambil untuk trip ini</p>
            @forelse ($pickupPoints as $point)
                <label class="flex items-start gap-2 text-sm">
                    <input type="checkbox" name="pickup_point_ids[]" value="{{ $point->id }}" class="mt-0.5 rounded border-stone-300 text-teal-700 focus:ring-teal-700"
                        @checked(in_array($point->id, $selectedPoints)) @disabled($locked)>
                    <span><span class="font-medium">{{ $point->name }}</span> <span class="text-stone-600">{{ $point->address }}</span></span>
                </label>
            @empty
                <p class="text-sm text-stone-600">Belum ada titik ambil. <a href="{{ route('seller.pickup-points.create') }}" class="font-medium text-teal-700 underline">Tambah titik ambil</a> dulu.</p>
            @endforelse
            @if ($locked)
                @foreach ($selectedPoints as $pointId)
                    <input type="hidden" name="pickup_point_ids[]" value="{{ $pointId }}">
                @endforeach
            @endif
            @error('pickup_point_ids') <p class="text-xs font-medium text-red-700">{{ $message }}</p> @enderror
            @error('pickup_point_ids.*') <p class="text-xs font-medium text-red-700">{{ $message }}</p> @enderror
        </div>
    </div>
</fieldset>

<fieldset class="space-y-4">
    <legend class="text-base font-semibold">Aturan & tampilan</legend>
    <x-textarea name="fee_policy" label="Kebijakan fee" :value="$trip->fee_policy" rows="2" required
        hint="Mis. fee 10% dari harga barang, minimal Rp10.000/item." />
    <x-textarea name="description" label="Deskripsi & aturan" :value="$trip->description" rows="5" required
        hint="Toko yang dikunjungi, barang yang tidak diterima, cara komplain." />
    <x-file-upload name="cover" label="Foto sampul (16:9)" />
</fieldset>
