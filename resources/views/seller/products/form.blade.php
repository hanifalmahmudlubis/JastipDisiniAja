<x-layouts.seller :title="$product->exists ? 'Ubah produk' : 'Tambah produk'">
    <a href="{{ route('seller.trips.show', $trip) }}" class="inline-flex items-center gap-1 text-sm font-medium text-teal-700">
        <x-icon name="arrow-left" class="size-4" /> {{ $trip->title }}
    </a>
    <h1 class="text-xl font-bold md:text-2xl">{{ $product->exists ? 'Ubah produk' : 'Tambah produk' }}</h1>

    <form method="POST" enctype="multipart/form-data" novalidate
        action="{{ $product->exists ? route('seller.trips.products.update', [$trip, $product]) : route('seller.trips.products.store', $trip) }}"
        class="max-w-2xl space-y-5 rounded-2xl bg-white/90 p-5 shadow-sm ring-1 ring-stone-200 backdrop-blur"
        x-data="{ price: {{ (int) old('estimated_price', $product->estimated_price ?? 0) }}, fee: {{ (int) old('jastip_fee', $product->jastip_fee ?? 0) }} }">
        @csrf
        @if ($product->exists) @method('PUT') @endif

        @if ($product->status === \App\Enums\ProductStatus::Held)
            <div class="rounded-xl border border-amber-700/20 bg-amber-50 p-3 text-sm text-amber-700">
                Ditahan untuk review: {{ $product->held_reason }} Ubah isinya bila keliru, sistem akan mengecek ulang.
            </div>
        @endif

        <x-input name="name" label="Nama barang" :value="$product->name" required maxlength="120" placeholder="Brownies Amanda original" />
        <div class="space-y-1">
            <label for="category_id" class="block text-sm font-medium">Kategori</label>
            <select id="category_id" name="category_id" required class="block h-11 w-full rounded-xl border-stone-200 bg-white focus:border-teal-700 focus:ring-teal-700">
                <option value="">Pilih kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>
                        {{ $category->name }}{{ $category->is_restricted ? ' (perlu review admin)' : '' }}
                    </option>
                @endforeach
            </select>
            @error('category_id') <p class="text-xs font-medium text-red-700">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-input name="estimated_price" type="number" min="1000" step="500" inputmode="numeric" label="Estimasi harga barang (Rp)" :value="$product->estimated_price" required x-model.number="price" />
            <x-input name="jastip_fee" type="number" min="0" step="500" inputmode="numeric" label="Fee jastip per item (Rp)" :value="$product->jastip_fee" required x-model.number="fee" />
            <x-input name="quota" type="number" min="1" label="Kuota (jumlah maks)" :value="$product->quota" required />
            <x-input name="weight_gram" type="number" min="0" step="50" label="Berat estimasi (gram)" :value="$product->weight_gram" required hint="Untuk menghitung ongkir." />
        </div>

        {{-- Pratinjau harga untuk pembeli, ikut berubah saat mengetik --}}
        <div class="flex items-center justify-between rounded-xl bg-gradient-to-r from-teal-50 to-violet-50 px-4 py-3 text-sm ring-1 ring-teal-700/10">
            <span class="text-stone-700">Pembeli melihat</span>
            <span class="text-lg font-bold tabular-nums text-teal-700"
                x-text="'Rp' + (Number(price) + Number(fee)).toLocaleString('id-ID')"></span>
        </div>

        <x-input name="variants" label="Varian (opsional)" :value="$product->variants" placeholder="S, M, L atau Original, Keju" hint="Pisahkan dengan koma." />
        <x-textarea name="description" label="Deskripsi (opsional)" :value="$product->description" rows="3" />
        <x-input name="note" label="Catatan untuk pembeli (opsional)" :value="$product->note" placeholder="Harga bisa berubah mengikuti toko" />

        @if ($product->exists && $product->images->isNotEmpty())
            <fieldset>
                <legend class="text-sm font-medium">Foto saat ini <span class="font-normal text-stone-600">(centang untuk menghapus)</span></legend>
                <div class="mt-2 flex flex-wrap gap-3">
                    @foreach ($product->images as $image)
                        <label class="group relative cursor-pointer">
                            <img src="{{ Storage::disk('public')->url($image->path) }}" alt="{{ $product->name }}" class="size-20 rounded-xl object-cover ring-1 ring-stone-200 transition group-has-[:checked]:opacity-40">
                            <input type="checkbox" name="remove_image_ids[]" value="{{ $image->id }}" class="absolute right-1 top-1 rounded border-stone-300 text-red-700 focus:ring-red-700">
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endif
        <x-file-upload name="images[]" label="Foto produk (maks 5)" multiple hint="Foto pertama jadi sampul. Format JPG, PNG, atau WebP." />

        <div class="flex flex-wrap gap-2">
            <x-button>{{ $product->exists ? 'Simpan perubahan' : 'Tambah produk' }}</x-button>
            <x-button :href="route('seller.trips.show', $trip)" variant="ghost">Batal</x-button>
        </div>
    </form>

    @if ($product->exists)
        <form method="POST" action="{{ route('seller.trips.products.destroy', [$trip, $product]) }}" class="max-w-2xl">
            @csrf @method('DELETE')
            <x-button variant="ghost" class="text-red-700">Hapus produk ini</x-button>
        </form>
    @endif
</x-layouts.seller>
