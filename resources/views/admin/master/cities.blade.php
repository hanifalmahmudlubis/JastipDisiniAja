<x-layouts.admin title="Kota">
    <header class="space-y-3">
        <h1 class="text-xl font-bold md:text-2xl">Master data</h1>
        @include('admin.master._tabs')
        <p class="text-sm text-stone-600">Data kota/kabupaten diimpor dari seeder (kode wilayah Kemendagri). {{ number_format($cities->total(), 0, ',', '.') }} hasil.</p>
    </header>

    <form method="GET" class="flex items-end gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200">
        <x-input name="q" label="Cari kota / provinsi" :value="$q" wrapper-class="min-w-0 flex-1" />
        <x-button>Cari</x-button>
    </form>

    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-stone-200">
        <table class="min-w-full text-sm">
            <thead class="border-b border-stone-200 text-left text-xs text-stone-600">
                <tr><th class="px-4 py-3 font-semibold">Kode</th><th class="px-4 py-3 font-semibold">Nama</th><th class="px-4 py-3 font-semibold">Provinsi</th></tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach ($cities as $city)
                    <tr><td class="px-4 py-2 font-mono text-xs">{{ $city->code }}</td><td class="px-4 py-2">{{ $city->display_name }}</td><td class="px-4 py-2">{{ $city->province_name }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $cities->links() }}
</x-layouts.admin>
