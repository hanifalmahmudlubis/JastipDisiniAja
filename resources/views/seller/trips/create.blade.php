<x-layouts.seller title="Buat trip">
    <h1 class="text-xl font-bold md:text-2xl">Buat trip</h1>
    <form method="POST" action="{{ route('seller.trips.store') }}" enctype="multipart/form-data"
        class="max-w-2xl space-y-6 rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-200" novalidate>
        @include('seller.trips._form')
        <div class="flex gap-2">
            <x-button>Simpan sebagai draf</x-button>
            <x-button :href="route('seller.trips.index')" variant="ghost">Batal</x-button>
        </div>
    </form>
</x-layouts.seller>
