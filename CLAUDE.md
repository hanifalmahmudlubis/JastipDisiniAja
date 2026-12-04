# CLAUDE.md — Aturan untuk Claude di proyek Marketplace Jastip

Baca file ini sebelum mengerjakan apa pun. Sumber kebenaran:
- **Kebutuhan produk:** `PRD-Marketplace-Jastip.md`
- **Tampilan & komponen:** `DESIGN.md`
Jika kode bertentangan dengan dokumen, tanyakan dulu — jangan diam-diam memilih salah satu.

## Komunikasi
- Jawab dalam **Bahasa Indonesia**; istilah teknis boleh bahasa Inggris.
- Bedakan fakta yang sudah dicek, asumsi, dan saran. Jangan bilang "sudah dites" kalau belum menjalankan test.
- Akhiri setiap balasan dengan satu baris rekomendasi model & effort untuk tugas itu.

## Stack (jangan diganti tanpa persetujuan)
- Laravel 13 · PHP ≥ 8.3 · **SQLite** (file `database/database.sqlite`, tanpa XAMPP/MySQL; disetujui pemilik 4 Des 2026) · Blade + Livewire 3 + Alpine.js · Tailwind CSS 3
  - MySQL/MariaDB tetap didukung dengan `DB_CONNECTION=mysql` (contoh: `OrderCodeGenerator` punya jalur untuk keduanya). Kode baru harus jalan di **keduanya** — hindari SQL khusus satu driver.
- Auth: Laravel Breeze saja (2FA admin dihapus 4 Des 2026 atas keputusan pemilik; Fortify tidak dipakai). Admin dilindungi password, rate limit login, dan audit log.
- Realtime: Laravel Reverb + Laravel Echo; fallback polling Livewire
- Queue `database`, storage disk lokal (`public` + private `local`)
- **Tidak boleh** menambah layanan/API berbayar. Dependency baru harus dijelaskan alasannya dan disetujui dulu.

## Perintah
```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite          # Windows: New-Item database\database.sqlite
php artisan migrate --seed
php artisan db:seed --class=DemoSeeder  # data demo (opsional, bukan untuk production)
npm run dev
php artisan serve
php artisan reverb:start
php artisan queue:work
php artisan schedule:work
php artisan test
./vendor/bin/pint            # format kode
```

## Arsitektur & konvensi
- Controller tipis → validasi di **Form Request** → logika di **Service** (`app/Services`) → Eloquent Model.
- **Transisi status order hanya lewat satu tempat** (`OrderStatusService` / method model), sesuai state machine di PRD §4. Setiap transisi menulis `order_status_histories`.
- Otorisasi lewat **Policy** (`OrderPolicy`, `TripPolicy`, `ProductPolicy`, `ConversationPolicy`, `ReviewPolicy`). Jangan cek role manual di controller.
- Role disimpan di kolom `users.role` (`buyer`/`seller`/`admin`) + middleware `role:`. Jangan menambah package permission tanpa alasan kuat.
- **Hanya pembeli yang memesan** (keranjang, checkout, pesanan, ulasan, alamat): route `role:buyer` + cek `isBuyer()` di service. Penjual & admin tidak bisa memesan.
- Akun penjual **selalu** lewat pengajuan + ACC admin (`SellerApplicationService::approve`). Jangan membuat jalan pintas mengubah role ke `seller`.
- Uang = **integer rupiah**. Tidak pernah float.
- Waktu disimpan UTC, ditampilkan `Asia/Jakarta`.
- Status & enum memakai **PHP backed enum** (`app/Enums`), bukan string tersebar.
- Nama tabel/kolom bahasa Inggris snake_case; teks UI bahasa Indonesia (file `lang/id`).
- UI wajib memakai Blade component di `resources/views/components` dan token di `DESIGN.md`. Warna **hanya** token `ocean` (slate #06141B–#4A5C6A), `sun` (beige #ECE5DB), `ink` (netral slate #CCD0CF/#9BA8AB) dan `bloom` (merah redup, khusus error); biru debu `mist-*` (#9DBBD1, latar lembut), aksen coral `coral-*` (tombol sorot/garis/hover; teks kecil `coral-700`) dan #E5A100 untuk bintang — revisi 8 "Etalase"; huruf Archivo lebar (judul) + Inter (teks); sudut besar & tombol pil; tanpa ilustrasi/emotikon buatan (foto dari penjual/admin saja); banner beranda dikelola admin; jangan memakai palet Tailwind lain, gradasi dekoratif, atau animasi hias.
- Fitur yang sengaja dihapus (jangan dibangun lagi tanpa diminta): request barang custom, rating penjual ke pembeli, halaman statistik penjual, bookmark/ikuti penjual/langganan kota, 2FA admin.

## Integrasi API (payment & shipping)
- Kode aplikasi hanya boleh memanggil interface `App\Contracts\PaymentGateway` dan `App\Contracts\ShippingProvider`. **Jangan** memanggil SDK Midtrans/Xendit/RajaOngkir/Biteship langsung dari controller/service lain.
- Driver aktif dipilih dari `config/payment.php` / `config/shipping.php` (`PAYMENT_DRIVER`, `SHIPPING_DRIVER`). Default `manual`.
- Driver API yang belum dibeli tetap berupa **template**: method lengkap, komentar TODO, melempar `IntegrationNotConfiguredException` bila key kosong. Jangan isi dengan logika palsu atau URL tebakan.
- Webhook: wajib verifikasi signature/token, idempoten, catat ke `webhook_logs`, jangan percaya status dari query string redirect.
- API key hanya di `.env`. Jangan pernah ditulis di kode, seeder, log, test, atau commit.

## Keamanan (tidak boleh dilanggar)
- Setiap route yang menampilkan/mengubah data milik user harus lewat Policy (cegah IDOR).
- Tidak memakai `{!! !!}` untuk data dari user (termasuk isi chat & ulasan).
- `$fillable` eksplisit; `role`, `status`, `verification_status` tidak boleh mass-assign dari request user.
- Upload: validasi `mimes` + `max`; bukti bayar, KTP/selfie disimpan di disk **private** dan disajikan lewat controller yang memeriksa Policy.
- Checkout yang mengurangi kuota: `DB::transaction` + `lockForUpdate`. Di SQLite, `lockForUpdate` diabaikan; serialisasi dijamin `transaction_mode` **IMMEDIATE** di `config/database.php` — jangan diubah ke DEFERRED.
- Kode ambil (pickup) disimpan sebagai hash, maks 5 percobaan.
- Channel broadcast privat harus diotorisasi di `routes/channels.php` (hanya peserta percakapan).
- Rate limit: login, kirim chat, upload, webhook.
- Data pribadi (no. HP, alamat, identitas) tidak boleh masuk log.

## Database
- Perubahan skema selalu lewat migration baru; jangan edit migration yang sudah dijalankan di lingkungan bersama.
- Tambahkan index untuk kolom filter yang sering dipakai (lihat PRD §7).
- Eager loading untuk daftar; hindari N+1.
- **Jangan** menjalankan `migrate:fresh`, `db:wipe`, `DROP`, `TRUNCATE`, atau update massal tanpa izin eksplisit.

## Testing
- Setiap fitur baru minimal punya **feature test** untuk: jalur sukses, user tanpa hak (403/404), dan validasi gagal.
- Wajib ada test untuk: transisi status order (sah & tidak sah), race kuota checkout, otorisasi channel chat, review (1 per order, teks wajib ≤ 2★), kode pickup, webhook signature salah.
- Integrasi diuji memakai driver fake, bukan memanggil API sungguhan.
- Test memakai SQLite in-memory (`phpunit.xml`), tidak menyentuh database dev.
- Jalankan `php artisan test` dan `./vendor/bin/pint --test` sebelum menyatakan selesai; laporkan hasil apa adanya.

## Cara kerja
1. Baca file terkait dan pola yang sudah ada sebelum menulis kode; pakai ulang helper/komponen yang ada.
2. Kerjakan satu fitur/slice kecil per langkah, sesuai urutan sprint di PRD §10.
3. Perubahan minimal; tidak refactor hal yang tidak terkait.
4. Jangan menghapus/menimpa pekerjaan user. Cek `git status` sebelum edit besar.
5. Jangan commit, push, force push, atau `git reset --hard` tanpa diminta.
6. Setelah selesai: ringkas file yang diubah, alasannya, cara menguji, dan apa yang belum diverifikasi.

## Jangan
- Jangan meniru nama, logo, warna khas, atau aset Shopee.
- Jangan membuat fitur di luar PRD tanpa bertanya.
- Jangan menyebut kode "production ready" tanpa bukti test.
