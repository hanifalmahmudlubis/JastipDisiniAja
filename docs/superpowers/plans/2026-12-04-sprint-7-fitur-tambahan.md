# Sprint 7 — Fitur tambahan (desain §6)

Tanpa dependency baru: grafik memakai SVG server-side seperti dashboard admin; peta memakai tautan
OpenStreetMap dari koordinat titik ambil (tanpa Leaflet).

1. **Request barang custom.** Pembeli mengajukan barang (nama, deskripsi, link referensi, qty) di trip `open`.
   Penjual memberi harga + fee → dibuat produk `is_custom` (kuota = qty, hanya terlihat pemohon) dan langsung
   masuk keranjang pembeli; atau menolak dengan alasan. Pembeli bisa membatalkan selama masih menunggu.
   Batas 5 permintaan menunggu per pembeli per trip. Notifikasi ke kedua pihak.
2. **Statistik penjual** `/seller/stats`: order & pendapatan 8 minggu (SVG), produk terlaris, tingkat selesai,
   median waktu respons chat 30 hari.
3. **Badge "Jastiper Terpercaya"** — command `jastip:recalculate-seller-stats` (harian): hitung
   `completed_orders_count`, `completed_trips_count`, `dispute_rate`, `avg_response_minutes`;
   `is_trusted` = rating ≥ 4.7 ∧ ≥ 20 order selesai ∧ dispute < 3%.
4. **Rating penjual ke pembeli** (tepat bayar, mudah dihubungi, 1–5 + catatan) untuk order `completed`/`refunded`,
   sekali per order. Rata-rata ditampilkan hanya ke penjual di halaman detail order.
5. **Hapus akun (UU PDP)**: ditolak bila masih ada order aktif (sebagai pembeli atau penjual) atau trip open berisi order.
   Data pribadi dianonimkan (nama, email, HP, bio, avatar, alamat, dokumen & rekening penjual, 2FA), sesi diakhiri,
   akun di-soft-delete; order, ulasan, dan chat tetap ada. Halaman **Syarat & Ketentuan** dan **Kebijakan Privasi**.
6. **Email notifikasi**: setting `mail_notifications`; bila aktif notifikasi in-app juga dikirim ke email terverifikasi.
7. **Bagikan trip** (Web Share API, fallback salin link) dan tautan "Lihat di peta" untuk titik ambil berkoordinat.
8. Ban penjual → trip `open` miliknya disembunyikan otomatis (desain §5.10).
