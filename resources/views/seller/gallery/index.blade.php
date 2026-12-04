<x-layouts.seller title="Galeri">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold md:text-2xl">Galeri</h1>
            <p class="text-sm text-ink-600">Pilih foto yang tampil di kartu jastipmu: unggah foto lalu kaitkan ke jastip. Foto terbaru yang dikaitkan dipakai sebagai gambar kartu (kecuali jastip punya foto sampul).</p>
        </div>
        <x-button :href="route('seller.gallery.create')"><x-icon name="plus" class="size-5" /> Tambah gambar</x-button>
    </header>

    @if ($images->isEmpty())
        <x-empty-state icon="shopping-bag" title="Galeri masih kosong" description="Unggah foto kota tujuan, barang titipan, atau suasana perjalananmu supaya jastipmu lebih menarik."
            action-label="Tambah gambar" :action-href="route('seller.gallery.create')" />
    @else
        <p class="text-sm text-ink-500">{{ $images->count() }} dari {{ $limit }} gambar</p>
        <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($images as $image)
                <li class="group flex flex-col">
                    <div class="aspect-[4/3] overflow-hidden rounded-2xl bg-ink-100">
                        <img src="{{ $image->url() }}" alt="{{ $image->caption ?: 'Gambar galeri' }}" loading="lazy" class="size-full object-cover transition-transform duration-700 group-hover:scale-105">
                    </div>
                    <div class="mt-3 flex-1">
                        <p class="font-semibold leading-snug">{{ $image->caption ?: 'Tanpa keterangan' }}</p>
                        <p class="text-sm text-ink-500">{{ $image->trip ? 'Gambar untuk: '.$image->trip->title : 'Tidak dikaitkan ke jastip tertentu' }}</p>
                    </div>
                    <div class="mt-3 flex gap-2" x-data>
                        <x-button :href="route('seller.gallery.edit', $image)" variant="secondary" size="sm">Ubah</x-button>
                        <form method="POST" action="{{ route('seller.gallery.destroy', $image) }}" x-on:submit="if (! confirm('Hapus gambar ini dari galeri?')) $event.preventDefault()">
                            @csrf @method('DELETE')
                            <x-button variant="ghost" size="sm" class="text-bloom-700">Hapus</x-button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.seller>
