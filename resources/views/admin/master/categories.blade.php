<x-layouts.admin title="Kategori">
    <header class="space-y-3">
        <h1 class="text-xl font-bold md:text-2xl">Master data</h1>
        @include('admin.master._tabs')
    </header>

    <form method="POST" action="{{ route('admin.master.categories.store') }}" class="flex flex-wrap items-end gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200">
        @csrf
        <x-input name="name" label="Kategori baru" required wrapper-class="min-w-0 flex-1" />
        <label class="flex h-11 items-center gap-2 text-sm"><input type="checkbox" name="is_restricted" value="1" class="size-4 rounded border-stone-300 text-teal-700 focus:ring-teal-700"> Barang terbatas (produk ditahan untuk ditinjau)</label>
        <x-button>Tambah</x-button>
    </form>

    <ul class="stagger space-y-2">
        @foreach ($categories as $category)
            <li class="rounded-2xl bg-white p-3 shadow-sm ring-1 ring-stone-200" x-data="{ edit: false }">
                <div class="flex flex-wrap items-center justify-between gap-3" x-show="! edit">
                    <p class="text-sm">
                        <span class="font-semibold">{{ $category->name }}</span>
                        @if ($category->is_restricted) <span class="ml-1 rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-amber-700/20">Terbatas</span> @endif
                        <span class="block text-xs text-stone-600">{{ $category->products_count }} produk</span>
                    </p>
                    <div class="flex gap-2">
                        <x-button type="button" variant="ghost" size="sm" x-on:click="edit = true">Ubah</x-button>
                        @unless ($category->products_count)
                            <form method="POST" action="{{ route('admin.master.categories.destroy', $category) }}">@csrf @method('DELETE')<x-button variant="ghost" size="sm" class="text-red-700">Hapus</x-button></form>
                        @endunless
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.master.categories.update', $category) }}" x-show="edit" x-cloak class="flex flex-wrap items-end gap-3">
                    @csrf @method('PUT')
                    <x-input name="name" id="name-{{ $category->id }}" label="Nama" :value="$category->name" required wrapper-class="min-w-0 flex-1" />
                    <label class="flex h-11 items-center gap-2 text-sm"><input type="checkbox" name="is_restricted" value="1" @checked($category->is_restricted) class="size-4 rounded border-stone-300 text-teal-700 focus:ring-teal-700"> Terbatas</label>
                    <x-button size="sm">Simpan</x-button>
                    <x-button type="button" variant="ghost" size="sm" x-on:click="edit = false">Batal</x-button>
                </form>
            </li>
        @endforeach
    </ul>
</x-layouts.admin>
