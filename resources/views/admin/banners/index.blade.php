<x-layouts.admin title="Banner beranda">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold md:text-2xl">Banner beranda</h1>
            <p class="text-sm text-ink-600">Gambar iklan atau pengumuman di bagian atas beranda. Banner aktif bergeser tiap 5 detik dan bisa digeser manual.</p>
        </div>
        @if ($banners->count() < $max)
            <x-button :href="route('admin.banners.create')"><x-icon name="plus" class="size-5" /> Tambah banner</x-button>
        @endif
    </header>

    @if ($banners->isEmpty())
        <x-empty-state icon="home" title="Belum ada banner" description="Selama kosong, beranda menampilkan banner bawaan berisi ajakan mencari jastip."
            action-label="Tambah banner" :action-href="route('admin.banners.create')" />
    @else
        <p class="text-sm text-ink-500">{{ $banners->count() }} dari {{ $max }} banner · urutan kecil tampil lebih dulu</p>
        <ul class="space-y-3">
            @foreach ($banners as $banner)
                <li class="flex flex-col gap-4 rounded-xl border border-ink-200 bg-white p-3 sm:flex-row sm:items-center">
                    <img src="{{ $banner->url() }}" alt="{{ $banner->title ?: 'Banner' }}" class="aspect-[8/3] w-full rounded-lg object-cover sm:w-64 {{ $banner->is_active ? '' : 'opacity-50' }}">
                    <div class="min-w-0 flex-1 text-sm">
                        <p class="font-semibold">{{ $banner->title ?: 'Tanpa judul' }}</p>
                        <p class="truncate text-ink-500">{{ $banner->link_url ?: 'Tidak bertautan' }}</p>
                        <p class="mt-1 text-xs text-ink-500">Urutan {{ $banner->sort }} · {{ $banner->is_active ? 'Aktif' : 'Disembunyikan' }}</p>
                    </div>
                    <div class="flex gap-2" x-data>
                        <x-button :href="route('admin.banners.edit', $banner)" variant="secondary" size="sm">Ubah</x-button>
                        <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" x-on:submit="if (! confirm('Hapus banner ini?')) $event.preventDefault()">
                            @csrf @method('DELETE')
                            <x-button variant="ghost" size="sm" class="text-bloom-700">Hapus</x-button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.admin>
