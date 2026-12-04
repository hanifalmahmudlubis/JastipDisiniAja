<x-layouts.admin :title="$banner->exists ? 'Ubah banner' : 'Tambah banner'">
    <h1 class="text-xl font-bold md:text-2xl">{{ $banner->exists ? 'Ubah banner' : 'Tambah banner' }}</h1>

    <form method="POST" enctype="multipart/form-data"
        action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}"
        class="max-w-2xl space-y-5 rounded-xl border border-ink-200 bg-white p-5" novalidate>
        @csrf
        @if ($banner->exists) @method('PUT') @endif

        @if ($banner->exists)
            <img src="{{ $banner->url() }}" alt="{{ $banner->title ?: 'Banner' }}" class="aspect-[8/3] w-full rounded-xl object-cover">
        @endif

        <x-file-upload name="image" :label="$banner->exists ? 'Ganti gambar' : 'Gambar banner'" :required="! $banner->exists" :max-kb="4096"
            hint="Ukuran ideal 1600×600 piksel (lebar). Teks penting jangan di tepi gambar." />
        <x-input name="title" label="Judul (opsional)" :value="$banner->title" maxlength="120" hint="Dipakai sebagai teks alternatif untuk pembaca layar." />
        <x-input name="link_url" label="Tautan saat diklik (opsional)" :value="$banner->link_url" placeholder="/trips atau https://…" />
        <x-input name="sort" type="number" min="0" max="999" label="Urutan" :value="$banner->sort" />
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="rounded border-ink-300 text-ocean-700 focus:ring-ocean-700" @checked(old('is_active', $banner->is_active))>
            Tampilkan di beranda
        </label>

        <div class="flex gap-2">
            <x-button>{{ $banner->exists ? 'Simpan perubahan' : 'Tambah banner' }}</x-button>
            <x-button :href="route('admin.banners.index')" variant="ghost">Batal</x-button>
        </div>
    </form>
</x-layouts.admin>
