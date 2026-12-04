<x-app-layout title="Kebijakan Privasi">
    <article class="mx-auto max-w-3xl space-y-6 rounded-3xl bg-white p-6 text-sm leading-relaxed text-stone-800 shadow-sm ring-1 ring-stone-200 md:p-10 md:text-base">
        <header>
            <p class="text-sm font-semibold text-teal-700">Berlaku sejak 4 Desember 2026 · mengacu pada UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi</p>
            <h1 class="mt-1 text-2xl font-extrabold md:text-3xl">Kebijakan Privasi</h1>
        </header>

        <section class="space-y-2">
            <h2 class="text-lg font-bold">Data yang kami kumpulkan</h2>
            <ul class="list-disc space-y-1 pl-5">
                <li><strong>Akun:</strong> nama, email, nomor HP, kota.</li>
                <li><strong>Transaksi:</strong> alamat pengiriman, bukti transfer, struk, riwayat status pesanan.</li>
                <li><strong>Penjual:</strong> nama toko, rekening bank, foto selfie dan (opsional) KTP untuk verifikasi.</li>
                <li><strong>Keamanan:</strong> log login (IP, perangkat, waktu) dan catatan aksi admin.</li>
            </ul>
        </section>

        <section class="space-y-2">
            <h2 class="text-lg font-bold">Siapa yang bisa melihat</h2>
            <ul class="list-disc space-y-1 pl-5">
                <li>Nomor HP, alamat, dan rekening hanya terlihat oleh pihak yang bertransaksi denganmu.</li>
                <li>Bukti bayar, struk, KTP, dan selfie disimpan di penyimpanan privat dan hanya dibuka oleh pihak terkait serta admin.</li>
                <li>Admin hanya membaca chat pribadi bila percakapan itu dilaporkan atau terkait sengketa, dan setiap akses tercatat.</li>
                <li>Data pribadi tidak dijual dan tidak dicatat di log aplikasi.</li>
            </ul>
        </section>

        <section class="space-y-2">
            <h2 class="text-lg font-bold">Hakmu</h2>
            <ul class="list-disc space-y-1 pl-5">
                <li>Melihat dan memperbarui data di halaman Profil.</li>
                <li><strong>Menghapus akun</strong> dari halaman Profil bila tidak ada pesanan yang masih berjalan. Nama, email, no. HP, alamat, dan dokumen dihapus; riwayat pesanan dan ulasan tetap disimpan tanpa identitasmu untuk integritas transaksi.</li>
                <li>Menghubungi admin lewat menu Chat → Hubungi Admin untuk pertanyaan privasi.</li>
            </ul>
        </section>

        <section class="space-y-2">
            <h2 class="text-lg font-bold">Keamanan</h2>
            <p>Kami memakai koneksi terenkripsi, password yang di-hash, kode ambil yang disimpan sebagai hash, verifikasi 2 langkah untuk admin, dan pembatasan percobaan login.</p>
        </section>

        <p>Lihat juga <a href="{{ route('legal.terms') }}" class="font-semibold text-teal-700 underline">Syarat &amp; Ketentuan</a>.</p>
    </article>
</x-app-layout>
