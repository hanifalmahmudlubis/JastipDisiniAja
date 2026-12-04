# JastipKu — Marketplace Jasa Titip

Marketplace jastip: **jastiper** mengumumkan trip ("saya ke Bandung 10–14 Jan"), membuka daftar barang titipan,
**pembeli** memesan, transfer langsung ke jastiper, lalu memantau status sampai barang diterima.
Semua komunikasi lewat chat realtime. **Admin** memverifikasi penjual, memoderasi, dan menengahi sengketa.

Dokumen sumber: [PRD](PRD-Marketplace-Jastip.md) · [Desain UI](DESIGN.md) ·
[Keputusan teknis](docs/superpowers/specs/2026-12-03-jastipku-design.md) · rencana per sprint di `docs/superpowers/plans/`.

## Fitur utama

- **Pembeli:** katalog trip & pencarian, keranjang per trip, checkout dengan kuota aman (row lock), transfer manual + unggah bukti,
  tagihan tambahan (harga aktual/ongkir) yang bisa ditolak per barang, kode ambil 6 digit, ulasan dengan foto.
  Hanya akun pembeli yang bisa memesan.
- **Penjual:** daftar sebagai penjual → **wajib di-ACC admin**, lalu kelola jastip/barang/titik ambil, verifikasi pembayaran,
  unggah struk, kirim/serah terima, refund, balas ulasan, badge *Jastiper Terpercaya*.
- **Admin:** dashboard, kelola user (tangguhkan/blokir/paksa logout/reset password/ubah role), verifikasi penjual,
  moderasi, laporan, keputusan sengketa, inbox bantuan, master data, pengaturan & mode maintenance, audit log, log login, status integrasi.
- **Realtime:** chat & notifikasi lewat Laravel Reverb, dengan fallback polling.
- **Integrasi siap pasang:** driver Midtrans/Xendit/RajaOngkir/Biteship berupa template; default `manual` (tanpa biaya API).

## Stack

Laravel 13 · PHP ≥ 8.3 · **SQLite** (bisa diganti MySQL/MariaDB) · Blade + Livewire 3 + Alpine.js · Tailwind CSS 3 ·
Breeze (auth) · Reverb + Echo · queue `database`.

## URL web

Semua alamat relatif terhadap `APP_URL` (lokal: `http://127.0.0.1:8000`). Rute yang berisi `{...}` butuh id data.

### Publik (tanpa login)
| URL | Keterangan |
|---|---|
| `/` | Beranda |
| `/trips` | Katalog trip (cari & urutkan) |
| `/trips/{trip}` | Detail trip |
| `/trips/{trip}/products/{product}` | Detail produk |
| `/sellers/{user}` | Profil penjual & ulasan |
| `/syarat-ketentuan` | Syarat & Ketentuan |
| `/kebijakan-privasi` | Kebijakan Privasi |
| `/login`, `/register`, `/forgot-password` | Masuk, daftar, lupa password |

### Pembeli (login sebagai pembeli — penjual & admin tidak bisa memesan)
| URL | Keterangan |
|---|---|
| `/cart` | Keranjang per trip |
| `/checkout/{trip}` | Checkout |
| `/orders` | Daftar pesanan saya |
| `/orders/{order}` | Detail pesanan, bayar, komplain, refund |
| `/orders/{order}/review` | Tulis ulasan |
| `/chat` | Chat realtime |
| `/notifications` | Notifikasi |
| `/me/addresses` | Alamat pengiriman |
| `/profile` | Profil & hapus akun |
| `/seller/apply` | Ajukan jadi penjual (ditinjau admin) |

### Penjual (login, sudah diverifikasi admin)
| URL | Keterangan |
|---|---|
| `/seller` | Ringkasan |
| `/seller/trips`, `/seller/trips/create` | Kelola trip |
| `/seller/pickup-points` | Titik ambil |
| `/seller/gallery` | Galeri gambar (tambah/ubah/hapus) yang tampil di beranda pembeli |
| `/seller/orders`, `/seller/orders/{order}` | Pesanan masuk |
| `/seller/reviews` | Ulasan & balasan |

### Admin (login sebagai admin)
| URL | Keterangan |
|---|---|
| `/admin` | Dashboard |
| `/admin/users` | Kelola user |
| `/admin/seller-applications` | Verifikasi penjual |
| `/admin/orders` | Pesanan |
| `/admin/moderation` | Moderasi produk, trip, ulasan |
| `/admin/reports` | Laporan |
| `/admin/disputes` | Sengketa |
| `/admin/support` | Inbox bantuan |
| `/admin/master/categories`, `/admin/master/banned-words`, `/admin/master/cities` | Master data |
| `/admin/settings` | Pengaturan & mode maintenance |
| `/admin/audit-logs`, `/admin/login-logs` | Audit log & log login |
| `/admin/integrations` | Status driver pembayaran & ongkir |

### Teknis
| URL | Keterangan |
|---|---|
| `/up` | Health check (untuk monitoring/VPS) |
| `/webhooks/payment/{provider}`, `/webhooks/shipping/{provider}` | Webhook provider (diverifikasi signature) |

## Menjalankan di lokal

Prasyarat: PHP 8.3+ (ekstensi `pdo_sqlite`, `gd`, `intl`, `zip`), Composer, Node 20+.
**Tidak perlu XAMPP/MySQL** dan folder proyek tidak harus di `htdocs` — database berupa satu file `database/database.sqlite`.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Isi `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET` di `.env` dengan teks acak apa saja bila masih kosong. Lalu:

```bash
touch database/database.sqlite          # Windows PowerShell: New-Item database\database.sqlite
php artisan migrate --seed            # tabel + data master (kota, kategori, pengaturan)
php artisan db:seed --class=DemoSeeder # opsional: akun & transaksi contoh (JANGAN di production)
php artisan storage:link
```

Jalankan semua proses (masing-masing di terminal sendiri):

```bash
php artisan serve          # http://127.0.0.1:8000
npm run dev                # Vite (aset)
php artisan reverb:start   # websocket chat & notifikasi
php artisan queue:work     # notifikasi & email
php artisan schedule:work  # batal otomatis, auto-terima, pengingat, statistik penjual
```

### Akun demo (setelah `DemoSeeder`)

| Peran | Email | Password |
|---|---|---|
| Admin | admin@jastipku.test | `password` |
| Penjual | rina@jastipku.test, bayu@jastipku.test, sari@jastipku.test | `password` |
| Pembeli | hanif@jastipku.test, putri@jastipku.test, … | `password` |

Data demo memakai nama, harga, dan deskripsi barang yang realistis. Gambar produk (1:1), sampul jastip (4:3), dan banner beranda (8:3, aman dipotong 16:9 di HP) adalah ilustrasi di `database/seeders/demo-images/` yang disalin ke disk `public` saat seeding. Jalankan `php artisan storage:link` agar gambarnya tampil.

Admin produksi dibuat lewat `php artisan jastip:make-admin email@domain.com` (password diminta tersembunyi).

## Test & kualitas

```bash
php artisan test              # feature test, memakai SQLite in-memory (tidak menyentuh database dev)
./vendor/bin/pint --test      # gaya kode
npm run build                 # pastikan aset bisa di-build
```

Test mencakup transisi status order (sah & tidak sah), race kuota checkout, otorisasi channel chat, review,
kode ambil, webhook dengan signature salah, paksa logout, sengketa, laporan, dan hapus akun.

## Deploy ke VPS (Ubuntu + Nginx)

1. Pasang PHP 8.3-FPM (+ ekstensi di atas), Nginx, Node 20, Composer, Supervisor. SQLite cukup untuk skala kecil
   (pastikan `database/` bisa ditulis user `www-data`); untuk trafik besar pakai MySQL 8 dengan `DB_CONNECTION=mysql`.
2. Clone repo ke `/var/www/jastipku`, lalu:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   cp .env.example .env && php artisan key:generate
   # isi .env: APP_ENV=production, APP_DEBUG=false, APP_URL=https://domainmu, DB_*, MAIL_*, REVERB_*
   php artisan migrate --force --seed
   php artisan storage:link
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   php artisan jastip:make-admin admin@domainmu
   ```
3. Hak akses: `chown -R www-data:www-data storage bootstrap/cache`.
4. Nginx: root ke `public/`, `try_files $uri $uri/ /index.php?$query_string;`, HTTPS lewat Certbot.
   Teruskan `/app` (websocket Reverb) ke `127.0.0.1:8080` dengan header `Upgrade`/`Connection`.
5. Supervisor menjalankan `php artisan queue:work --tries=3`, `php artisan reverb:start`;
   cron: `* * * * * cd /var/www/jastipku && php artisan schedule:run >> /dev/null 2>&1`.
6. Setelah update kode: `git pull && composer install --no-dev -o && npm ci && npm run build && php artisan migrate --force && php artisan optimize && php artisan queue:restart`.

## Integrasi pembayaran & ongkir

Driver dipilih lewat `PAYMENT_DRIVER` (`manual` | `midtrans` | `xendit`) dan `SHIPPING_DRIVER` (`manual` | `rajaongkir` | `biteship`).
API key **hanya** di `.env`. Driver API masih berupa template yang melempar `IntegrationNotConfiguredException` sampai key diisi
dan TODO di kelasnya dilengkapi (`app/Services/Payment`, `app/Services/Shipping`). Webhook: `POST /webhooks/{payment|shipping}/{provider}`
— diverifikasi signature, idempoten, dicatat di `webhook_logs` (lihat menu Admin → Integrasi).

## Database: SQLite

- File: `database/database.sqlite` (diabaikan git). Backup cukup salin file itu saat aplikasi tidak menulis,
  atau `sqlite3 database/database.sqlite ".backup backup.sqlite"`.
- `config/database.php` memakai `journal_mode=WAL` (pembaca tidak memblokir penulis), `busy_timeout=5000`
  (menunggu lock, bukan langsung "database is locked"), dan `transaction_mode=IMMEDIATE` (pengganti
  `lockForUpdate` agar checkout/kuota tetap berurutan).
- Pindah ke MySQL/MariaDB: ubah `DB_CONNECTION=mysql` + isi `DB_HOST/DB_PORT/DB_DATABASE/DB_USERNAME/DB_PASSWORD`,
  lalu `php artisan migrate --seed`. Data SQLite tidak ikut pindah otomatis.

## Keamanan (ringkas)

Otorisasi lewat Policy (anti-IDOR) · file privat (bukti bayar, KTP/selfie, bukti laporan) disajikan lewat controller ber-Policy ·
kode ambil disimpan sebagai hash, maks 5 percobaan · rate limit login, chat, upload, webhook, laporan · audit log aksi admin ·
admin tanpa registrasi publik (dibuat lewat command) · data pribadi tidak masuk log · hapus akun menganonimkan data (UU PDP).
