# Sprint 6 — Panel Admin

Spesifikasi: PRD §5.11–5.12, §8 (route admin), desain §7 baris 6.
Dikerjakan dalam dua bagian, masing-masing commit sendiri.

## 6a — Keamanan admin, user, dashboard, log, pengaturan

1. **2FA wajib untuk admin (Fortify).** Fortify dipakai hanya untuk TOTP: `Fortify::ignoreRoutes()`, trait
   `TwoFactorAuthenticatable`, action `EnableTwoFactorAuthentication` dan `ConfirmTwoFactorAuthentication`.
   - Middleware `EnsureAdminTwoFactor` di grup `/admin`:
     - belum `two_factor_confirmed_at` → `/admin/2fa/setup` (QR + kunci + konfirmasi kode → tampilkan recovery code sekali);
     - sudah aktif tapi sesi belum lolos (`admin_2fa_passed` ≠ id user) → `/admin/2fa/challenge` (kode TOTP atau recovery code, throttle 5/menit).
   - Test: helper `actingAs` di TestCase menandai sesi lolos 2FA untuk admin; factory `admin()` berisi secret terkonfirmasi.
2. **Paksa logout.** Kolom baru `users.force_logout_at`; listener `Login` menyimpan `auth.logged_in_at` di sesi.
   `EnsureUserIsActive` me-logout sesi yang login sebelum `force_logout_at`. Remember token diputar ulang.
3. **Manajemen user** (`AdminUserService`, semua diaudit): cari/filter, detail (pesanan, profil penjual, log login, audit),
   suspend sampai tanggal + alasan, ban permanen, aktifkan lagi, kirim tautan reset password, paksa logout, ubah role.
   Admin tidak boleh mengubah dirinya sendiri; role `seller` hanya bila profil penjual disetujui.
4. **Dashboard:** kartu angka (user, penjual aktif, trip open, laporan & dispute terbuka, antrean verifikasi),
   order per status, grafik batang order 8 minggu (SVG server-side, tanpa dependency baru).
5. **Audit log & log login:** daftar + filter; log login menyorot IP/email dengan ≥ 5 gagal dalam 24 jam.
6. **Pengaturan:** semua key `Setting` yang dipakai + `maintenance_mode` (middleware: non-admin melihat halaman 503,
   login tetap bisa). Perubahan diaudit.

## 6b — Moderasi, laporan, sengketa, bantuan, master data

1. **Moderasi** `/admin/moderation`: produk tertahan (setujui/sembunyikan), produk & trip tersembunyi, ulasan (sembunyikan/tampilkan).
2. **Laporan:** pengguna melapor trip/produk/ulasan/user/pesan (`ReportController`, rate limit, bukti opsional di disk privat).
   Admin: daftar, detail target, ubah status (ditinjau/selesai/ditolak) + catatan.
3. **Sengketa:** daftar & detail (riwayat status, pembayaran + bukti, struk, chat sengketa). Keputusan:
   - selesaikan untuk penjual → `completed`;
   - refund ke pembeli (nominal ≤ dana diterima) → `refund_requested` + refund baru;
   - refund terbukti sudah dikirim → `refunded` (transisi admin baru `disputed → refunded`).
   Notifikasi ke kedua pihak, audit.
4. **Pesanan (admin):** detail read-only + reset kode ambil yang terkunci (diaudit).
5. **Inbox bantuan:** daftar percakapan support (buka/tutup), balas lewat halaman chat yang ada.
6. **Master data:** kategori (CRUD + tanda terbatas), kata terlarang (tambah/hapus), kota (cari + lihat).
