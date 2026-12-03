<x-layouts.seller :title="$point->exists ? 'Ubah titik ambil' : 'Tambah titik ambil'">
    <h1 class="text-xl font-bold md:text-2xl">{{ $point->exists ? 'Ubah titik ambil' : 'Tambah titik ambil' }}</h1>

    <form method="POST" action="{{ $point->exists ? route('seller.pickup-points.update', $point) : route('seller.pickup-points.store') }}"
        class="max-w-xl space-y-4 rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-200" novalidate>
        @csrf
        @if ($point->exists) @method('PUT') @endif

        <x-input name="name" label="Nama tempat" :value="$point->name" required placeholder="Rumah Rina / Kantor / Kafe X" />
        <x-textarea name="address" label="Alamat lengkap" :value="$point->address" rows="3" required />
        <x-select name="city_id" label="Kota" :options="$cities" :value="$point->city_id" placeholder="Pilih kota" required />
        <x-input name="landmark_note" label="Patokan (opsional)" :value="$point->landmark_note" placeholder="Depan masjid, pagar hijau" />
        <x-input name="opening_hours" label="Jam operasional (opsional)" :value="$point->opening_hours" placeholder="Senin–Sabtu 09.00–17.00" />
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="rounded border-stone-300 text-teal-700 focus:ring-teal-700" @checked(old('is_active', $point->is_active))>
            Aktif (bisa dipilih di trip baru)
        </label>

        <div class="flex gap-2">
            <x-button>Simpan</x-button>
            <x-button :href="route('seller.pickup-points.index')" variant="ghost">Batal</x-button>
        </div>
    </form>
</x-layouts.seller>
