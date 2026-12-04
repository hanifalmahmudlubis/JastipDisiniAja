<x-app-layout title="Buku alamat">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold md:text-2xl">Buku alamat</h1>
            <p class="text-sm text-stone-600">Dipakai saat memilih "Dikirim". Alamat disalin ke pesanan, jadi mengubahnya tidak memengaruhi pesanan lama.</p>
        </div>
        <x-button :href="route('addresses.create')"><x-icon name="plus" class="size-5" /> Tambah alamat</x-button>
    </header>

    @if ($addresses->isEmpty())
        <x-empty-state icon="map-pin" title="Belum ada alamat" class="mt-6"
            description="Tambahkan alamat rumah atau kantor supaya checkout lebih cepat."
            action-label="Tambah alamat" :action-href="route('addresses.create')" />
    @else
        <ul class="mt-6 grid gap-3 sm:grid-cols-2 stagger">
            @foreach ($addresses as $address)
                <li class="relative rounded-2xl bg-white p-4 shadow-sm ring-1 transition hover:-translate-y-0.5 hover:shadow-md {{ $address->is_default ? 'ring-2 ring-teal-700' : 'ring-stone-200' }}">
                    <div class="flex items-start justify-between gap-2">
                        <p class="font-semibold">{{ $address->label }} <span class="font-normal text-stone-600">· {{ $address->recipient_name }}</span></p>
                        @if ($address->is_default)
                            <span class="rounded-full bg-gradient-to-r from-teal-700 to-cyan-700 px-2 py-0.5 text-xs font-semibold text-white">Utama</span>
                        @endif
                    </div>
                    <p class="mt-1 text-sm text-stone-600">{{ $address->phone }}</p>
                    <p class="mt-1 text-sm text-stone-700">{{ $address->full_address }}, {{ $address->district }}, {{ $address->city->name }}, {{ $address->province }} {{ $address->postal_code }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <x-button :href="route('addresses.edit', $address)" variant="secondary" size="sm">Ubah</x-button>
                        @unless ($address->is_default)
                            <form method="POST" action="{{ route('addresses.default', $address) }}">@csrf <x-button variant="ghost" size="sm">Jadikan utama</x-button></form>
                        @endunless
                        <form method="POST" action="{{ route('addresses.destroy', $address) }}">@csrf @method('DELETE') <x-button variant="ghost" size="sm" class="text-red-700">Hapus</x-button></form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-app-layout>
