<x-layouts.seller title="Ubah trip">
    <h1 class="text-xl font-bold md:text-2xl">Ubah trip</h1>
    <form method="POST" action="{{ route('seller.trips.update', $trip) }}" enctype="multipart/form-data"
        class="max-w-2xl space-y-6 rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-200" novalidate>
        @method('PUT')
        @include('seller.trips._form')
        <div class="flex gap-2">
            <x-button>Simpan perubahan</x-button>
            <x-button :href="route('seller.trips.show', $trip)" variant="ghost">Batal</x-button>
        </div>
    </form>
</x-layouts.seller>
