<x-app-layout :title="$address->exists ? 'Ubah alamat' : 'Tambah alamat'">
    <h1 class="text-xl font-bold md:text-2xl">{{ $address->exists ? 'Ubah alamat' : 'Tambah alamat' }}</h1>

    <form method="POST" action="{{ $address->exists ? route('addresses.update', $address) : route('addresses.store') }}"
        class="mt-4 max-w-xl space-y-4 rounded-2xl bg-white/90 p-5 shadow-sm ring-1 ring-stone-200 backdrop-blur" novalidate
        x-data="{ provinces: @js($cities->mapWithKeys(fn ($c) => [$c->id => $c->province_name])) }">
        @csrf
        @if ($address->exists) @method('PUT') @endif
        @if ($redirect) <input type="hidden" name="redirect" value="{{ $redirect }}"> @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <x-input name="label" label="Label" :value="$address->label" required placeholder="Rumah / Kantor" />
            <x-input name="recipient_name" label="Nama penerima" :value="$address->recipient_name ?? auth()->user()->name" required />
        </div>
        <x-input name="phone" type="tel" label="No. HP penerima" :value="$address->phone ?? auth()->user()->phone" inputmode="tel" required />
        <x-select name="city_id" label="Kota/kabupaten" :options="$cities->pluck('name', 'id')" :value="$address->city_id" placeholder="Pilih kota" required
            x-on:change="$refs.province.value = provinces[$event.target.value] ?? ''" />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-input name="province" label="Provinsi" :value="$address->province" required x-ref="province" />
            <x-input name="district" label="Kecamatan" :value="$address->district" required />
        </div>
        <x-input name="postal_code" label="Kode pos" :value="$address->postal_code" inputmode="numeric" maxlength="5" required />
        <x-textarea name="full_address" label="Alamat lengkap" :value="$address->full_address" rows="3" required
            hint="Nama jalan, nomor rumah, RT/RW, patokan." />

        <div class="flex gap-2">
            <x-button>Simpan alamat</x-button>
            <x-button :href="route('addresses.index')" variant="ghost">Batal</x-button>
        </div>
    </form>
</x-app-layout>
