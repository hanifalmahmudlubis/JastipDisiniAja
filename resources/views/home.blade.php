<x-app-layout title="Beranda">
    <section class="space-y-2 py-4">
        <h1 class="text-2xl font-bold md:text-4xl">Mau titip apa dari kota lain?</h1>
        <p class="max-w-xl text-sm text-stone-600 md:text-base">
            Temukan jastiper yang sedang pergi ke kota tujuanmu, titip barang sebelum order ditutup, dan pantau pesananmu sampai diterima.
        </p>
    </section>

    <x-empty-state icon="map-pin" title="Belum ada trip yang buka"
        description="Trip dari jastiper akan muncul di sini begitu mereka mengumumkan perjalanan." class="mt-6" />
</x-app-layout>
