<x-layouts.seller :title="$image->exists ? 'Ubah gambar' : 'Tambah gambar'">
    <h1 class="text-xl font-bold md:text-2xl">{{ $image->exists ? 'Ubah gambar' : 'Tambah gambar' }}</h1>

    <form method="POST" enctype="multipart/form-data"
        action="{{ $image->exists ? route('seller.gallery.update', $image) : route('seller.gallery.store') }}"
        class="max-w-xl space-y-5 rounded-xl border border-ink-200 bg-white p-5" novalidate>
        @csrf
        @if ($image->exists) @method('PUT') @endif

        @if ($image->exists)
            <div>
                <p class="mb-2 text-sm font-medium">Gambar saat ini</p>
                <img src="{{ $image->url() }}" alt="{{ $image->caption ?: 'Gambar galeri' }}" class="aspect-[4/3] w-full max-w-sm rounded-xl object-cover">
            </div>
        @endif

        <x-file-upload name="image" :label="$image->exists ? 'Ganti gambar' : 'Gambar'" :required="! $image->exists" hint="Foto JPG, PNG, atau WebP. Foto yang tajam dengan langit lapang tampil paling bagus di kartu." />
        <x-input name="caption" label="Keterangan (opsional)" :value="$image->caption" maxlength="120" placeholder="Mis. Gedung Sate di sore hari" />
        <x-select name="trip_id" label="Tampilkan di kartu jastip" :options="$trips->all()" :value="$image->trip_id" placeholder="Tidak dikaitkan ke jastip tertentu"
            hint="Foto ini jadi gambar kartu jastip yang dipilih (di beranda & pencarian). Bila jastip punya foto sampul, sampul yang dipakai." />

        <div class="flex gap-2">
            <x-button>{{ $image->exists ? 'Simpan perubahan' : 'Unggah gambar' }}</x-button>
            <x-button :href="route('seller.gallery.index')" variant="ghost">Batal</x-button>
        </div>
    </form>
</x-layouts.seller>
