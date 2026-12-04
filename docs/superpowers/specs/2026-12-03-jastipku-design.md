# Desain Implementasi — JastipKu (Marketplace Jastip)

| | |
|---|---|
| Tanggal | 3 Desember 2026 |
| Sumber kebenaran | `PRD-Marketplace-Jastip.md` (v1.1), `DESIGN.md`, `CLAUDE.md` |
| Status | Draft — menunggu persetujuan pemilik produk |

Dokumen ini **tidak mengulang** PRD. Ia mencatat (1) keputusan cara membangun, (2) celah logika PRD yang dilengkapi, (3) fitur tambahan di luar daftar wajib, dan (4) urutan pengerjaan. Bila dokumen ini diam tentang sesuatu, ikuti PRD/DESIGN/CLAUDE.md.

---

## 1. Intent

- **Apa:** marketplace jasa titip domestik — penjual mengumumkan trip, pembeli menitip barang, semua status order tercatat, chat realtime, review, admin memoderasi.
- **Kenapa (asumsi, belum dikonfirmasi pemilik):** proyek **portofolio** (folder `POLMED/PORTOFOLIO`) yang didemokan secara lokal (XAMPP), tetapi dibangun dengan disiplin aplikasi publik: policy, test, audit log, privasi data.
- **Arahan pemilik:** fitur **tidak terbatas pada Must** PRD; logika PRD yang kurang lengkap **dilengkapi/diimprovisasi** oleh builder. Semua improvisasi dicatat di §5–§6 supaya bisa ditinjau.

## 2. Goals / Non-goals / Anti-goals

**Goals**
1. Semua prioritas PRD §10 **Must + Should** berjalan end-to-end dengan driver `manual`.
2. Sebagian besar **Could** (lihat §6) ikut dibangun.
3. Setiap alur kritis punya feature test (CLAUDE.md §Testing); `php artisan test` dan `pint --test` hijau di akhir tiap sprint.
4. Ada **data demo** (seeder) sehingga aplikasi langsung bisa didemokan dengan akun admin/penjual/pembeli.

**Non-goals (v1)**
- Mengisi logika driver API Midtrans/Xendit/RajaOngkir/Biteship (tetap template, PRD §10 Won't).
- Push notification HP, aplikasi Flutter, jastip luar negeri.
- **DP (bayar sebagian)** — sengaja tidak dibangun: menambah tahap bayar kedua di hampir setiap status, sedangkan "tagihan tambahan" (§5.4) sudah menutupi kebutuhan bayar susulan. Bisa ditambah di versi berikutnya.
- Deploy ke hosting publik (disiapkan dokumentasinya saja di sprint akhir).

**Anti-goals** (gagal walau "jalan")
- Ada jalur yang mengubah `orders.status` di luar `OrderStatusService`.
- Data milik user lain bisa dibuka lewat ganti ID (IDOR), atau channel chat bisa di-subscribe non-peserta.
- Bukti bayar/KTP/selfie bisa diakses lewat URL publik.
- UI meniru Shopee, atau memakai warna di luar token DESIGN.md.
- Memakai layanan/API berbayar.

## 3. Constraints (fakta lingkungan, sudah dicek 3 Des 2026)

| Hal | Nilai |
|---|---|
| PHP | 8.4.26 (ext: pdo_mysql, pdo_sqlite, gd, intl, mbstring, zip, bcmath, fileinfo, openssl; **tanpa** sodium) |
| Composer / Node | 2.8.12 / 22.23 |
| Database lokal | **Diperbarui 4 Des 2026: SQLite** (`database/database.sqlite`) atas permintaan pemilik — tanpa XAMPP, folder tidak di `htdocs`. Catatan awal: **MariaDB 10.4** (XAMPP), bukan MySQL 8 seperti CLAUDE.md. Saat ini belum berjalan. Kompatibilitas Laravel 13 dengan MariaDB 10.4 **belum diverifikasi** — dicek di Sprint 1; bila gagal, minta pemilik meng-upgrade MariaDB/MySQL. |
| Versi paket terbaru yang kompatibel | Laravel **13**, Breeze 2.4, Livewire **3.8** (v4 ada, tapi CLAUDE.md menetapkan 3), Fortify 1.44, Reverb 1.14 |
| Git | Folder belum repo git → `git init` di awal Sprint 1; `graphify-out/` dimasukkan ke `.git/info/exclude`. **Tidak ada commit** selama pengerjaan otomatis (CLAUDE.md); pemilik bisa meminta commit per sprint kapan saja. |
| Fallback versi | Bila Laravel 13 menolak MariaDB 10.4, builder turun ke **Laravel 12** (tetap ≥ 11 sesuai CLAUDE.md) dengan versi Breeze/Livewire 3/Fortify/Reverb yang cocok, tanpa bertanya. |
| OS | Windows 11 — perintah dokumentasi ditulis agar jalan di PowerShell & Git Bash |

## 4. Approaches

| | Pendekatan | Trade-off | Keputusan |
|---|---|---|---|
| A | **Breeze stack Blade + Livewire 3 hanya untuk bagian interaktif** (keranjang, fulfillment picker, chat, lonceng notifikasi, input bintang, tabel admin) | Pola Controller → Form Request → Service persis CLAUDE.md; mudah diuji lewat HTTP feature test (IDOR/policy). Sedikit lebih banyak file daripada B. | **Dipilih** (pemilik menyerahkan "cara" ke builder) |
| B | Breeze stack Livewire/Volt — semua halaman komponen Livewire | Lebih cepat untuk UI, tetapi logika mudah bocor ke komponen (melanggar arsitektur CLAUDE.md) dan cenderung menarik Livewire 4 | Ditolak |
| C | Starter kit Laravel baru (Flux UI) | Bukan Breeze, gaya Flux bertabrakan dengan token DESIGN.md, sebagian komponen Flux berbayar | Ditolak |

## 5. Keputusan teknis & celah PRD yang dilengkapi

Semua butir di bagian ini adalah **keputusan builder** kecuali ditandai lain.

### 5.1 Fondasi
- Laravel 13 + Breeze (Blade) + Livewire 3.8 + Alpine (bundel Livewire) + Tailwind; Fortify sempat dipakai untuk 2FA admin lalu **dilepas** (2FA admin dihapus 4 Des 2026 atas keputusan pemilik).
- **Test DB:** SQLite in-memory (sama dengan driver dev sejak 4 Des 2026; sebelumnya MariaDB `jastipku_testing`). Test runner = PHPUnit bawaan.
- **Ikon:** komponen Blade SVG inline (`<x-icon name="...">`) berisi path Heroicons (MIT) — tidak menambah package.
- **Kompres gambar:** `ImageService` memakai ext GD (sudah ada) — resize sisi terpanjang 1600px, JPEG/WebP kualitas 80. Tidak menambah package.
- **Dependency JS baru** (semua gratis, MIT/BSD): `laravel-echo`, `pusher-js` (klien protokol saja). (`chart.js` dan `leaflet` akhirnya **tidak** dipakai: grafik = SVG sendiri, peta = tautan OSM.) Dependency PHP baru: `laravel/reverb`, `livewire/livewire` (`laravel/fortify` sudah dilepas). Tidak ada yang lain tanpa persetujuan.
- Enum PHP di `app/Enums`: `UserRole`, `UserStatus`, `VerificationStatus`, `TripStatus`, `ProductStatus`, `OrderStatus`, `FulfillmentMethod`, `PaymentType`, `PaymentStatus`, `ConversationType`, `ReportStatus`, `DisputeStatus`, dll. Label UI & warna badge diambil dari enum (`label()`, `color()`) sesuai DESIGN.md §4.
- Waktu disimpan UTC (`APP_TIMEZONE=UTC`), ditampilkan `Asia/Jakarta` lewat helper/`Carbon::setTimezone` di presenter.
- Teks UI di `lang/id`, locale default `id`.

### 5.2 Kuota (melengkapi PRD §5.5)
- **Produk:** `products.sold_count` naik saat checkout (reservasi) di dalam `DB::transaction` + `lockForUpdate` pada baris produk **dan** trip. Sisa = `quota − sold_count`.
- **Trip:** `quota_orders` = jumlah order trip yang **tidak** berstatus `cancelled`/`refunded`; `quota_weight_gram` = Σ(berat × qty) order aktif. Keduanya opsional (null = tak terbatas).
- **Pelepasan kuota:** saat order → `cancelled` atau `refunded`, `sold_count` dikurangi kembali (di dalam transisi `OrderStatusService`).
- Checkout ditolak dengan pesan "kuota habis" bila salah satu kuota terlampaui, atau trip bukan `open`, atau `close_order_at` sudah lewat.

### 5.3 State machine order — tambahan transisi
Diagram PRD §4 tetap berlaku. **Tambahan** (improvisasi) agar alur tidak buntu:

| Dari → Ke | Pemicu | Alasan |
|---|---|---|
| `waiting_verification` → `refund_requested` | Trip dibatalkan penjual | PRD hanya mengatur `paid`; uang yang sudah ditransfer tapi belum diverifikasi juga harus dikembalikan |
| `waiting_verification` → `disputed` | Pembeli, bila penjual tidak memverifikasi ≥ 3 hari (setting) | Menutup kasus "penjual tidak merespons" (PRD §5.11) |
| `paid` → `disputed`, `purchased` → `disputed` | Pembeli, bila tidak ada kemajuan status ≥ N hari setelah `estimated_arrival_date` (setting, default 3) | Sama |
| `refund_requested` → `disputed` | Pembeli menolak bukti refund ("belum diterima") | PRD menyebut pembeli mengonfirmasi refund, tapi tidak mengatur bila menolak |
| `price_adjustment` → `cancelled`? | **Tidak** — penolakan tetap → `refund_requested` (sesuai PRD) | — |
| `disputed` → `refund_requested` (**menggantikan** `disputed → refunded`) | Admin memutuskan untuk pembeli | Platform tidak memegang uang (bukan rekber), jadi order tidak boleh ditandai `refunded` sebelum penjual benar-benar mengembalikan dana. `disputes.refund_amount` (int, nullable) memungkinkan putusan refund sebagian; default = total dibayar. Penjual tidak upload bukti refund ≤ 3 hari → notifikasi admin + admin dapat men-suspend penjual dari halaman dispute. |

Aturan: setiap transisi lewat `OrderStatusService::transition($order, $to, $actor, $note)`, yang memvalidasi tabel transisi + aktor yang boleh (pembeli/penjual/admin/sistem), menulis `order_status_histories`, menjalankan efek samping (kuota, notifikasi, timestamp), dan melempar `InvalidOrderTransition` bila tidak sah. Aktor `system` = scheduler (actor_id null).

### 5.4 "Tagihan tambahan": penyesuaian harga + ongkir manual (melengkapi PRD §5.7, menjawab pertanyaan terbuka #4)
- Saat penjual menandai **barang dibeli**, ia mengisi: foto struk, **harga aktual per item**, dan (khusus `delivery`) **ongkir**.
- Sistem menghitung `delta = Σ(actual − estimated) × qty + ongkir`.
  - `delta > 0` → order ke `price_adjustment`; dibuat `payments` tipe `adjustment` (status `waiting`, tanpa bukti). Pembeli punya tiga pilihan:
    - **Setuju semua** → upload bukti → penjual verifikasi → `purchased`.
    - **Tolak item tertentu** (sesuai PRD §5.7 & DESIGN "[Tolak item]"): hanya item yang harganya naik yang bisa ditolak. Item ditolak → `order_items.status = rejected`, nilai estimasi item itu (harga+fee yang sudah dibayar) masuk `payments` tipe `refund`, kuota item dilepas, total dihitung ulang. Sisa delta (item yang diterima + ongkir) dibayar sebagai adjustment. Bila **semua** item ditolak → `refund_requested`.
    - **Tolak seluruhnya** (termasuk tidak setuju ongkir) → `refund_requested` (refund penuh). Risiko barang yang sudah dibeli ditanggung penjual sesuai kebijakan fee tripnya.
  - `delta < 0` → order tetap `purchased`; dibuat `payments` tipe `refund` sebesar |delta| yang wajib diselesaikan penjual (upload bukti) sebelum bisa menandai `shipped`/`ready_for_pickup`.
  - `delta = 0` → langsung lanjut.
- Ongkir di checkout: mode manual tampil "Ongkir diinfokan penjual setelah barang ditimbang" (DESIGN.md §5.3). Di mode API (`getRates` mengembalikan tarif) ongkir dipilih saat checkout dan tidak masuk tagihan tambahan.
- `orders.adjustment_total` dan `grand_total` selalu dihitung ulang dari item + pembayaran, bukan diketik.

### 5.5 Refund
- `refund_requested` → penjual upload bukti refund (payment tipe `refund`) → pembeli **konfirmasi** → `refunded`; **auto-konfirmasi** 3 hari setelah bukti diunggah (setting); pembeli menolak → `disputed`.

### 5.6 Batas waktu & scheduler (melengkapi PRD §4/§5)
Semua nilai default dari `settings`, bisa diubah admin.

| Job (jadwal) | Aksi |
|---|---|
| `CloseExpiredTrips` (tiap menit) | `open` → `closed` bila `close_order_at` lewat |
| `CancelUnpaidOrders` (tiap 5 menit) | `pending_payment` lewat `payment_due_at` (24 jam) → `cancelled`, kuota dilepas |
| `AutoConfirmDelivered` (tiap jam) | `shipped` ≥ 7 hari → `delivered` |
| `AutoCompleteOrders` (tiap jam) | `delivered` ≥ 2 hari (batas komplain) tanpa dispute → `completed`. Review tetap boleh sampai 30 hari setelah `delivered_at` |
| `AutoConfirmRefunds` (tiap jam) | Bukti refund ≥ 3 hari tanpa respons → `refunded` |
| `PickupReminders` (harian) | Pengingat H+1 dan H+3 untuk `ready_for_pickup`; lewat 7 hari → penjual boleh membuka dispute |
| `BookmarkClosingReminders` (tiap jam) | Notifikasi trip yang dibookmark tutup < 24 jam (sekali per user per trip) |
| `FinishTrips` (harian) | Trip `shopping`/`delivering`/`closed` yang semua ordernya terminal → `finished` |
| `RecalculateSellerStats` (harian) | `avg_response_minutes`, `completed_orders_count`, tingkat dispute, badge **Jastiper Terpercaya** |
| `ExpireSuspensions` (tiap jam) | `suspended` dengan `suspended_until` lewat → `active` |

### 5.7 Trip lifecycle (melengkapi PRD §4 Status Trip)
- Transisi: `draft→open` (syarat: ≥1 produk aktif, `close_order_at` di masa depan, ≥1 metode terima barang; bila pickup aktif → ≥1 titik ambil terhubung), `open→closed` (manual/otomatis), `closed→open` (hanya jika `close_order_at` diperpanjang ke masa depan), `closed→shopping→delivering`, `→finished` (otomatis), `draft|open|closed→cancelled` (wajib alasan; **ditolak** bila ada order berstatus `purchased` ke atas), `*→hidden` & `hidden→status sebelumnya` (admin; simpan `status_before_hidden`).
- Pembatalan trip: `pending_payment` → `cancelled`; `waiting_verification`/`paid` → `refund_requested`.
- Edit trip setelah ada order: hanya deskripsi, kebijakan, cover, perpanjangan `close_order_at`; kota/tanggal/metode terkunci. Trip dengan order tidak bisa dihapus (PRD).
- Produk: harga di order adalah **snapshot** (`order_items`); produk yang sudah pernah dipesan tidak dihapus, hanya `hidden`.
- Notifikasi trip publish: **satu** notifikasi per penerima walau ia follower **dan** pelanggan kota (union by user_id) — sesuai acceptance criteria PRD §12.

### 5.8 Kode ambil (pickup) — rekonsiliasi PRD vs CLAUDE.md
CLAUDE.md: kode **disimpan sebagai hash**; PRD/DESIGN: kode **ditampilkan** di halaman order pembeli dengan tombol salin. Solusi:
- Saat `ready_for_pickup`, simpan `pickup_code_nonce` (acak) + `pickup_code_hash = Hash::make(code)`, dengan `code = 6 digit dari HMAC-SHA256(APP_KEY, "pickup:{order_id}:{nonce}")`.
- Halaman pembeli **menghitung ulang** kode dari HMAC (butuh `APP_KEY`), sehingga database saja tidak membocorkan kode.
- Verifikasi penjual: `Hash::check`, maks 5 percobaan (`pickup_code_attempts`) → terkunci + notifikasi admin. Admin bisa **reset** (nonce baru, attempts 0, tercatat audit log).

### 5.9 Order & checkout
- Keranjang disimpan di DB (`cart_items`: user, trip, product, qty, variant, note) supaya tidak hilang antar perangkat; dikelompokkan per trip; checkout per trip (jawaban pertanyaan terbuka #5: satu order = satu trip).
- Kode order `JT-YYYYMMDD-NNNN` dari tabel `order_sequences` (per tanggal WIB) lewat satu upsert atomik: SQLite `ON CONFLICT … RETURNING`, MySQL `ON DUPLICATE KEY … LAST_INSERT_ID`.
- Penjual tidak bisa memesan dari trip sendiri; user `suspended`/`banned` tidak bisa checkout/chat.
- Rekening penjual hanya tampil di halaman bayar order (pihak order).

### 5.10 Akun, penjual, privasi (melengkapi PRD §5.1–5.2, §11)
- Jawaban pertanyaan terbuka #3: **selfie wajib, KTP opsional** (PRD §5.2 sudah menyebut opsional). Jawaban #2: **platform gratis, tanpa komisi**; uang transfer langsung ke penjual (bukan rekber).
- Pengajuan penjual yang ditolak boleh diajukan ulang. Disetujui → `role=seller` (tetap bisa membeli). Registrasi penjual bisa dimatikan admin.
- `EnsureUserIsActive` middleware: user `suspended`/`banned` di-logout dengan pesan alasan + tanggal berakhir.
- Ban penjual → trip `open` miliknya disembunyikan, order aktif ditandai untuk ditinjau admin (tampil di dashboard admin).
- **Hapus akun (UU PDP)** — tambahan: user bisa meminta hapus akun bila tidak ada order aktif; data pribadi dianonimkan (nama "Pengguna dihapus", email/HP/alamat/dokumen dihapus), order & ulasan tetap untuk integritas data. Halaman **Syarat & Ketentuan** dan **Kebijakan Privasi** (statis) dibuat.
- Admin membaca chat hanya untuk percakapan yang dilaporkan / terkait dispute; setiap akses tercatat di `audit_logs`.
- Admin dibuat lewat seeder/command `php artisan jastip:make-admin`; tanpa 2FA (2FA admin dihapus 4 Des 2026 atas keputusan pemilik).

### 5.11 Chat & notifikasi
- Channel `private-conversation.{id}` dan `private-App.Models.User.{id}` diotorisasi di `routes/channels.php`.
- Polling fallback Livewire (`wire:poll.4s`) aktif otomatis bila Echo gagal konek; indikator "Mode tidak realtime".
- Notifikasi chat hanya dibuat bila penerima tidak sedang membuka percakapan itu (heuristik: `last_read_message_id` tertinggal + tidak ada aktivitas 30 detik).
- Rata-rata waktu respons penjual = median selisih pesan pertama pembeli → balasan pertama penjual per percakapan `buyer_seller` 30 hari terakhir.

### 5.12 Review
Sesuai PRD §5.10. Tambahan: review membuat order `completed` bila masih `delivered`; edit sekali dalam 7 hari; rata-rata dihitung ulang (exclude `is_hidden`) di `ReviewService`.

## 6. Fitur tambahan di luar Must/Should

| Fitur | Sumber | Catatan |
|---|---|---|
| Request barang custom | PRD Could | Pembeli mengajukan barang di luar daftar pada trip `open`; penjual menerima dengan harga & fee → menjadi item keranjang pembeli (produk `custom` milik trip, kuota 1, hanya terlihat pemohon) |
| Statistik penjual | PRD Could | Grafik order & pendapatan fee per minggu (SVG `<x-bar-chart>`), produk terlaris, tingkat selesai, median waktu balas |
| Email notifikasi | PRD Could | Duplikat ke email bila setting `mail_notifications` aktif; dev memakai driver log |
| Peta titik ambil | PRD Could | Koordinat diisi penjual; pembeli mendapat tautan "Lihat di peta" ke OpenStreetMap (tanpa Leaflet) |
| Rating penjual ke pembeli | PRD Could | Tepat bayar, mudah dihubungi; hanya terlihat penjual lain |
| Data demo | Improvisasi | `DemoSeeder`: 1 admin, 3 penjual terverifikasi, 5 pembeli, kota Indonesia (provinsi + kab/kota), kategori, trip di berbagai status, order di berbagai status, ulasan, percakapan |
| Pencarian kata kunci & urutan | Improvisasi | `/trips?q=` mencari judul trip & nama produk |
| Bagikan trip | Improvisasi | Tombol ↗ memakai Web Share API, fallback salin link |
| Hapus akun + halaman legal | Improvisasi (PRD §11) | Lihat §5.10 |
| DP | PRD Could | **Tidak** dibangun (lihat Non-goals) |

## 7. Urutan pengerjaan

Mengikuti PRD §10, satu sprint = satu rencana implementasi (`docs/superpowers/plans/`), dikerjakan dengan TDD, diakhiri `php artisan test` + `./vendor/bin/pint --test` + review kode. Builder **melanjutkan otomatis** ke sprint berikutnya dan melaporkan hasil tiap sprint; berhenti dan bertanya hanya bila ada keputusan milik pemilik atau test gagal yang tidak bisa diperbaiki.

| Sprint | Isi |
|---|---|
| 1 | `git init`, Laravel 13 + Breeze Blade + Livewire 3, config DB (dev & testing), enum, migrasi **seluruh** skema PRD §7 + kolom tambahan dokumen ini, model + relasi, seeder kota/kategori/setting, layout `app/seller/admin`, komponen Blade dasar + token DESIGN.md, role middleware, `EnsureUserIsActive`, rate limit login + `login_attempts`, make-admin command |
| 2 | Pengajuan & verifikasi penjual (file private), CRUD trip & produk + lifecycle trip §5.7, upload/kompres gambar, kata/kategori terlarang (held), halaman publik beranda/cari/detail trip/produk/profil penjual + filter & urutan |
| 3 | Buku alamat, titik ambil, keranjang DB, checkout pickup/delivery dengan kuota §5.2, `OrderStatusService` + tabel transisi lengkap, `PaymentGateway` + `ManualPaymentGateway`, upload & verifikasi bukti bayar, riwayat status, `CancelUnpaidOrders` |
| 4 | Reverb + Echo, chat 3 tipe (teks, gambar, kartu order/produk, read, blokir, lapor, rate limit), notifikasi in-app + lonceng realtime, follow, langganan kota, bookmark, notifikasi trip publish (dedupe) |
| 5 | Struk + tagihan tambahan §5.4, `ShippingProvider` + `ManualShippingProvider`, kirim (resi) & pickup (kode §5.8), konfirmasi terima, refund §5.5, semua scheduler §5.6, review bintang lengkap |
| 5b | Template driver Midtrans/Xendit/RajaOngkir/Biteship, `IntegrationNotConfiguredException`, webhook route + signature + idempoten + `webhook_logs`, halaman admin Integrasi, test driver fake |
| 6 | Admin: dashboard + grafik, users (suspend/ban/reset/paksa logout/ubah role), verifikasi penjual, moderasi, laporan, dispute (keputusan + override status), inbox support, master data, pengaturan, audit & login log (2FA dibatalkan) |
| 7 | Fitur §6 (custom request, statistik, email, peta, rating pembeli, hapus akun, legal, share), badge & statistik penjual |
| 8 | Hardening: review keamanan (`security-review`), aksesibilitas, empty/loading/error state, N+1 check, `DemoSeeder` final, README cara menjalankan (dev & deploy VPS) |

## 8. Yang diserahkan ke builder

- Nama class/route/komponen detail di luar yang disebut PRD/DESIGN/CLAUDE.md.
- Isi teks UI selain contoh di DESIGN.md (ikuti §8 DESIGN: santai-sopan, "kamu").
- Struktur test per fitur (asal memenuhi daftar wajib CLAUDE.md).
- Ukuran halaman pagination, urutan default, ikon tepat per tempat.
- Detail visual di luar wireframe DESIGN.md, tetap memakai token yang ada.

## 9. Status implementasi (diperbarui 4 Des 2026)

Sprint 1–8 selesai dan sudah di-push. Penyimpangan dari rencana awal:

| Topik | Rencana | Implementasi |
|---|---|---|
| Database | MariaDB 10.4 (XAMPP) | **SQLite** (permintaan pemilik). WAL + `busy_timeout` + `transaction_mode=IMMEDIATE` menggantikan row lock |
| Test | MariaDB `jastipku_testing` | SQLite in-memory (383 test) |
| Grafik | Chart.js | Komponen `<x-bar-chart>` (SVG/HTML), tanpa dependency |
| Peta | Leaflet + OSM | Tautan OpenStreetMap dari koordinat |
| Transisi sengketa | `disputed → completed / refund_requested` | Ditambah keputusan "refund sah": `disputed → refund_requested → refunded` (tanpa lompatan langsung) |
| Request custom | Status pending/accepted/rejected | Ditambah `cancelled` (dibatalkan pembeli), maks 5 permintaan menunggu per trip |
| Hapus akun | Anonimisasi | Plus trip yang belum selesai dibatalkan; ditolak bila ada order berjalan |
| 2FA admin | TOTP Fortify wajib | **Dihapus** atas keputusan pemilik; admin dilindungi password, rate limit login, audit log |
| Akses role | Penjual tetap bisa membeli | **Hanya pembeli yang memesan**; menu & route dipisah per role; notifikasi in-app ditulis langsung (tanpa menunggu queue) |
| Fitur | Custom request, rating pembeli, statistik penjual, bookmark/follow/langganan kota | **Dihapus** (di luar alur inti); tabelnya di-drop lewat migrasi `drop_pruned_feature_tables` |
| Desain | Berwarna penuh animasi | **Revisi 7 "Toko"** (persis referensi toko modern): beige #ECE5DB, hitam #151515, zaitun #3A3A36; Archivo lebar + Inter; hero bersudut besar, katalog geser, kartu kota, footer 4 kolom, tombol pil; ilustrasi SVG landmark per kota di kartu |
| Kode | — | Peta struktur kode: `graphify-out/` (lokal, tidak di-commit) |

