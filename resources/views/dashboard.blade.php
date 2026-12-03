<x-app-layout title="Pesanan saya">
    <h1 class="text-xl font-bold md:text-2xl">Halo, {{ auth()->user()->name }}</h1>
    <x-empty-state icon="receipt" title="Belum ada pesanan" class="mt-6"
        description="Cari trip ke kota tujuanmu dan titip barang sebelum order ditutup."
        action-label="Cari trip" :action-href="route('home')" />
</x-app-layout>
