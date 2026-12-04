# PRD — Marketplace Jasa Titip (Jastip)

| | |
|---|---|
| **Versi** | 1.2 — disesuaikan dengan implementasi (4 Des 2026): database SQLite, grafik tanpa library, peta via tautan OSM |
| **Tanggal** | 3 Desember 2026 |
| **Pemilik produk** | Hanif Almahmud Lubis |
| **Status** | Draft untuk review |
| **Nama kerja** | *JastipKu* (placeholder, bebas diganti) |

> **Jawaban singkat: bisa 100% gratis tanpa API berbayar.**
> Laravel + **SQLite** (tanpa server database; MySQL tetap bisa) + **Laravel Reverb** (websocket self-hosted) untuk chat realtime, pembayaran **transfer manual + upload bukti**, ongkir dan resi **diinput manual**, data kota dari **seeder lokal**. Yang tidak sepenuhnya gratis hanya **hosting online** yang bisa menjalankan websocket (lihat §2).

---

## Daftar isi

1. [Ringkasan produk](#1-ringkasan-produk)
2. [Bisa gratis tanpa API? (jawaban jujur)](#2-bisa-gratis-tanpa-api-jawaban-jujur)
3. [Role & hak akses](#3-role--hak-akses)
4. [Alur utama jastip & status](#4-alur-utama-jastip--status)
5. [Fitur detail per modul](#5-fitur-detail-per-modul)
6. [Tech stack gratis](#6-tech-stack-gratis)
7. [Skema database](#7-skema-database)
8. [Daftar halaman / route](#8-daftar-halaman--route)
9. [Kebutuhan non-fungsional & keamanan](#9-kebutuhan-non-fungsional--keamanan)
10. [Scope MVP vs nanti + tahapan pengerjaan](#10-scope-mvp-vs-nanti--tahapan-pengerjaan)
11. [Risiko, aspek hukum, pertanyaan terbuka](#11-risiko-aspek-hukum-pertanyaan-terbuka)
12. [Acceptance criteria & Definition of Done](#12-acceptance-criteria--definition-of-done)

---

## 1. Ringkasan produk

### Masalah
- Jastip saat ini berjalan lewat Instagram/WhatsApp: info trip tersebar di story, order dicatat manual di chat, bukti transfer hilang, dan pembeli sulit menilai apakah penjual bisa dipercaya.
- Pembeli tidak tahu siapa yang sedang/akan pergi ke kota tertentu.

### Solusi
Marketplace khusus jastip. **Penjual (jastiper)** mengumumkan **trip** ("saya ke Bandung 10–14 Jan"), membuka **Open Jastip** berisi daftar barang yang bisa dititip, lalu **pembeli** order, bayar, dan memantau status sampai barang diterima. Semua komunikasi lewat **chat realtime** di dalam aplikasi. **Admin** memverifikasi penjual, memoderasi konten, menangani laporan & sengketa, dan mengatur keamanan.

### Perbedaan dengan marketplace biasa (Shopee)
| Aspek | Marketplace biasa | Marketplace jastip |
|---|---|---|
| Stok | Penjual sudah punya barang | Barang **belum dibeli**; dibeli saat trip |
| Waktu | Bisa order kapan saja | Hanya selama **window open jastip** (ada tanggal tutup) |
| Harga | Pasti | **Estimasi** + fee jastip; harga aktual bisa beda → perlu penyesuaian |
| Kuota | Stok gudang | **Kuota** terbatas (kapasitas bagasi/berat) |
| Pemicu | Katalog | **Trip/news** ke kota tertentu |

### Tujuan
1. Pembeli bisa menemukan jastip ke kota tujuan dalam < 1 menit (filter kota & tanggal).
2. Semua order tercatat dengan status jelas dari bayar sampai diterima.
3. Penipuan bisa ditekan lewat verifikasi penjual, rating, laporan, dan audit admin.

### Metrik sukses (untuk evaluasi/demo)
| Metrik | Target awal |
|---|---|
| Order yang mencapai status `completed` | ≥ 80% dari order terbayar |
| Waktu respons chat (pesan terkirim → tampil di lawan bicara) | < 1 detik di jaringan normal |
| Laporan penipuan yang ditangani admin | 100% diproses < 2×24 jam |
| Sengketa (dispute) | < 5% dari order |

### Di luar scope (non-goals) v1
- Payment gateway otomatis (Midtrans/Xendit) — karena butuh API & biaya.
- Cek ongkir otomatis (RajaOngkir) dan tracking resi otomatis.
- Aplikasi mobile native (web responsif dulu; Flutter bisa fase berikutnya).
- Jastip luar negeri (aturan bea cukai lebih rumit — lihat §11).

---

## 2. Bisa gratis tanpa API? (jawaban jujur)

**Bisa**, untuk seluruh fitur inti. Rinciannya:

| Kebutuhan | Biasanya pakai | Versi gratis tanpa API | Catatan |
|---|---|---|---|
| Chat realtime | Pusher / Firebase (berbayar setelah kuota) | **Laravel Reverb** (websocket server, open source, jalan di server sendiri) + Laravel Echo di browser | Butuh proses yang terus berjalan (`php artisan reverb:start`) |
| Notifikasi | Firebase Cloud Messaging, OneSignal | **Notifikasi in-app** (tabel `notifications` Laravel + broadcast via Reverb) | Push ke HP saat app ditutup **tidak** termasuk |
| Email (opsional) | SendGrid, Mailgun | Driver **log** (atau Mailpit) saat lokal; SMTP Gmail saat online; dinyalakan admin lewat pengaturan `mail_notifications` | SMTP Gmail gratis tapi ada batas harian; boleh dimatikan sama sekali |
| Pembayaran | Midtrans / Xendit | **Transfer manual + upload bukti**, dikonfirmasi penjual | **Template driver Midtrans/Xendit sudah disiapkan** (§5.13), tinggal isi API key |
| Ongkir & resi | RajaOngkir, Biteship, Binderbyte | **Input manual** oleh penjual (kurir, ongkir, no. resi) | **Template driver ekspedisi sudah disiapkan** (§5.13), tinggal isi API key |
| Ambil di tempat | — | **Titik ambil** milik penjual + **kode ambil 6 digit** | Tidak butuh API sama sekali |
| Data kota | API wilayah | **Seeder** dari dataset kode wilayah Kemendagri (file SQL/CSV publik) | Cukup tingkat provinsi + kab/kota |
| Peta | Google Maps API | Tidak diperlukan. **Diimplementasikan:** koordinat titik ambil + tautan "Lihat di peta" ke OpenStreetMap (tanpa library peta) | OSM punya kebijakan penggunaan wajar untuk tile |
| Login | Google OAuth | **Email + password** (Laravel Breeze) | OAuth Google sebenarnya gratis, tapi itu API — skip |
| 2FA admin | SMS OTP (berbayar) | **Tidak dipakai** (2FA admin dihapus 4 Des 2026 atas keputusan pemilik) | Admin cukup password kuat + rate limit login + audit log |
| Upload gambar | Cloudinary, S3 | **Disk lokal** (`storage/app/public`) | Backup manual |

### Batasan yang harus Anda tahu
1. **Hosting.**
   - Lokal (`php artisan serve` + SQLite, tanpa XAMPP): **gratis total**, cukup untuk tugas akhir/demo.
   - Shared hosting murah biasanya **tidak bisa** menjalankan Reverb (tidak ada proses permanen). Solusinya: fallback **polling** setiap 3–5 detik (chat "hampir realtime").
   - VPS: realtime penuh. Beberapa cloud punya tier gratis (mis. Oracle Cloud Always Free), tapi syarat dan ketersediaannya bisa berubah, dan biasanya minta kartu kredit untuk verifikasi.
2. **Tidak ada push notification ke HP** saat aplikasi/tab ditutup. Pengguna melihat notifikasi saat membuka aplikasi.
3. **Pembayaran manual** = penjual harus cek mutasi rekening sendiri. Ini realistis untuk jastip skala kecil, tapi bukan pengalaman semulus Shopee.

---

## 3. Role & hak akses

### Definisi role
| Role | Siapa | Cara mendapatkan |
|---|---|---|
| **Pembeli** | Default setiap user terdaftar | Register |
| **Penjual** | Pembeli yang mengajukan jadi jastiper | Ajukan verifikasi → disetujui admin |
| **Admin** | Pengelola platform | Dibuat lewat seeder/command, **tidak bisa** register publik |

> Keputusan desain: satu akun bisa menjadi pembeli **dan** penjual (seperti Shopee). Disimpan sebagai `role` (`buyer`/`seller`/`admin`) + status verifikasi penjual. Penjual tetap bisa membeli dari penjual lain. Cukup kolom `role` + Laravel Policy; package role/permission belum diperlukan untuk 3 role.

### Matriks hak akses
| Aksi | Pembeli | Penjual | Admin |
|---|:-:|:-:|:-:|
| Register, login, edit profil | ✅ | ✅ | ✅ (login saja) |
| Lihat trip & open jastip | ✅ | ✅ | ✅ |
| Follow penjual / langganan kota | ✅ | ✅ | — |
| Buat/edit/hapus trip (news) | — | ✅ milik sendiri | ✅ moderasi (sembunyikan) |
| CRUD produk di open jastip | — | ✅ milik sendiri | ✅ moderasi |
| Buat order | ✅ | ✅ (bukan di trip sendiri) | — |
| Upload bukti bayar | ✅ order sendiri | — | lihat |
| Konfirmasi pembayaran, update status order, input resi | — | ✅ order di tripnya | ✅ override saat dispute |
| Ajukan penyesuaian harga | — | ✅ | lihat |
| Chat pembeli ↔ penjual | ✅ | ✅ | baca hanya bila dispute/laporan |
| Chat ke admin (support) | ✅ | ✅ | ✅ |
| Beri rating & ulasan | ✅ setelah selesai | ✅ (rating pembeli, opsional) | hapus ulasan melanggar |
| Laporkan user/trip/produk/chat | ✅ | ✅ | proses |
| Ajukan dispute | ✅ | ✅ | putuskan |
| Verifikasi penjual | — | — | ✅ |
| Suspend/ban user | — | — | ✅ |
| Kelola kategori, kota, kata terlarang, pengaturan | — | — | ✅ |
| Lihat audit log & dashboard | — | dashboard toko sendiri | ✅ semua |

---

## 4. Alur utama jastip & status

### Alur besar
```mermaid
flowchart LR
    A[Penjual buat Trip<br/>kota asal → tujuan, tanggal] --> B[Tambah produk<br/>Open Jastip]
    B --> C[Publish → notifikasi<br/>ke follower & pelanggan kota]
    C --> D[Pembeli order<br/>sebelum tanggal tutup]
    D --> E[Pembeli transfer<br/>+ upload bukti]
    E --> F{Penjual cek<br/>pembayaran}
    F -- valid --> G[Penjual belanja<br/>upload foto struk]
    F -- tidak valid --> E
    G --> H{Harga aktual<br/>beda?}
    H -- ya --> I[Penyesuaian harga<br/>pembeli setuju / refund selisih]
    H -- tidak --> J[Kirim / COD<br/>input kurir + resi]
    I --> J
    J --> K[Pembeli konfirmasi<br/>diterima]
    K --> L[Selesai + rating]
```

### Status Trip
| Status | Arti | Pemicu |
|---|---|---|
| `draft` | Belum terlihat publik | Penjual membuat |
| `open` | Menerima order | Penjual publish |
| `closed` | Tidak menerima order baru | Lewat `close_order_at` (scheduler) atau manual |
| `shopping` | Penjual sedang belanja di kota tujuan | Penjual |
| `delivering` | Barang dalam pengiriman | Penjual |
| `finished` | Semua order selesai/batal | Otomatis |
| `cancelled` | Trip batal | Penjual (wajib alasan) → semua order terbayar masuk refund |
| `hidden` | Disembunyikan admin | Admin (moderasi) |

### Status Order (state machine)
```mermaid
stateDiagram-v2
    [*] --> pending_payment
    pending_payment --> waiting_verification: pembeli upload bukti
    pending_payment --> cancelled: batas bayar lewat / pembeli batal
    waiting_verification --> paid: penjual konfirmasi
    waiting_verification --> pending_payment: bukti ditolak (alasan)
    paid --> purchased: penjual upload struk
    paid --> refund_requested: penjual tidak dapat barang / trip batal
    purchased --> price_adjustment: harga aktual > estimasi
    price_adjustment --> purchased: pembeli setuju & bayar selisih
    price_adjustment --> refund_requested: pembeli menolak
    purchased --> shipped: dikirim: input kurir + resi
    purchased --> ready_for_pickup: ambil di tempat: jadwal siap
    ready_for_pickup --> delivered: penjual input kode 6 digit benar
    ready_for_pickup --> disputed: tidak diambil lewat batas
    shipped --> delivered: pembeli konfirmasi terima
    shipped --> delivered: otomatis N hari setelah dikirim
    delivered --> completed: rating / otomatis
    shipped --> disputed: pembeli komplain
    delivered --> disputed: komplain dalam batas waktu
    disputed --> completed: admin putuskan untuk penjual
    disputed --> refunded: admin putuskan untuk pembeli
    refund_requested --> refunded: penjual upload bukti refund
    completed --> [*]
    refunded --> [*]
    cancelled --> [*]
```

Aturan penting:
- Setiap perubahan status **dicatat** di `order_status_histories` (siapa, kapan, dari → ke, catatan).
- Transisi hanya boleh sesuai diagram; divalidasi di satu tempat (service/model), bukan di tiap controller.
- Harga aktual **lebih murah** dari estimasi → selisih dikembalikan (dicatat sebagai refund parsial).
- Batas waktu default (bisa diatur admin): bayar 24 jam, auto-diterima 7 hari setelah `shipped`, komplain 2 hari setelah `delivered`.

---

## 5. Fitur detail per modul

### 5.1 Autentikasi & akun
- Register (nama, email, no. HP, password), login, logout, lupa password (via email; kalau email dimatikan, reset oleh admin).
- Verifikasi email (opsional, bisa dinonaktifkan di pengaturan).
- Profil: foto, bio, kota domisili, rekening bank (khusus penjual, untuk menerima transfer).
- Ganti password; daftar sesi aktif + "logout dari semua perangkat".
- ~~2FA TOTP wajib untuk admin~~ — 2FA admin dihapus 4 Des 2026 atas keputusan pemilik. Admin hanya dibuat lewat command, tanpa registrasi publik.
- Akun di-suspend tidak bisa login; tampil pesan alasan + tanggal berakhir.

### 5.2 Pengajuan & verifikasi penjual
- Form: nama toko, kota domisili, no. HP, rekening bank, foto selfie, (opsional) foto identitas.
- Status: `pending` → `approved` / `rejected` (dengan alasan).
- Badge "Terverifikasi" di profil penjual.
- Data identitas disimpan **private** (bukan di folder public), hanya admin yang bisa melihat; lihat §11 soal UU PDP.

### 5.3 Trip / News (inti produk)
Field:
| Field | Tipe | Wajib | Keterangan |
|---|---|:-:|---|
| Judul | string | ✅ | "Jastip Bandung — FO & oleh-oleh" |
| Kota asal | FK cities | ✅ | |
| Kota tujuan | FK cities | ✅ | kota tempat belanja |
| Tanggal berangkat / pulang | date | ✅ | pulang ≥ berangkat |
| Tutup order | datetime | ✅ | ≤ tanggal berangkat (atau saat trip) |
| Estimasi barang sampai | date | ✅ | |
| Kuota | int | – | jumlah order maks, atau berat maks (kg) |
| Metode pengiriman | enum multi | ✅ | kurir / COD / ambil sendiri |
| Kebijakan fee | text | ✅ | mis. "fee 10% atau min Rp10.000/item" |
| Deskripsi & aturan | text | ✅ | |
| Cover | image | – | |

Fitur:
- CRUD trip milik sendiri; trip yang sudah ada order **tidak bisa dihapus**, hanya dibatalkan.
- Saat `open`: notifikasi ke **follower penjual** dan pengguna yang **berlangganan kota tujuan**.
- Halaman beranda: trip terbaru, filter kota tujuan, tanggal, kategori, urutkan (segera tutup, terbaru, rating penjual).
- Countdown "tutup dalam X jam".
- Scheduler otomatis mengubah `open` → `closed` saat lewat `close_order_at`.

### 5.4 Produk dalam Open Jastip (CRUD)
| Field | Keterangan |
|---|---|
| Nama, kategori, foto (maks 5) | |
| Estimasi harga barang | integer rupiah |
| Fee jastip per item | integer rupiah |
| Kuota / stok | jumlah maks yang bisa dititip |
| Berat estimasi (gram) | untuk ongkir manual |
| Varian (opsional) | ukuran/warna sebagai teks, mis. "S, M, L" |
| Catatan | "harga bisa berubah mengikuti toko" |

- **Request barang custom** (opsional, fase 2): pembeli minta barang yang tidak ada di daftar; penjual menerima → menjadi item order.
- Produk yang mengandung kata/kategori terlarang (diatur admin) tertahan untuk review.

### 5.5 Keranjang & order
- Satu order = **satu trip** satu pembeli (seperti Shopee yang memisahkan per toko).
- Keranjang per trip; validasi ulang kuota dan status trip saat checkout.
- Checkout: pilih metode pengiriman, alamat, catatan.
- Rincian biaya: Σ(harga estimasi × qty) + Σ(fee × qty) + ongkir (diisi penjual setelah barang dibeli, atau estimasi di awal).
- Opsi pembayaran **DP** (fase 2): bayar fee + persentase dulu.
- Pengurangan kuota memakai transaksi DB + `lockForUpdate` agar dua pembeli tidak mengambil kuota terakhir bersamaan (di SQLite: transaksi `IMMEDIATE` yang mengunci tulis sejak awal).

### 5.6 Pembayaran manual
- Halaman bayar menampilkan rekening penjual, total, batas waktu.
- Pembeli upload bukti (jpg/png/pdf, maks 2 MB).
- Penjual: terima / tolak (wajib alasan). Ditolak → pembeli bisa upload ulang.
- Refund: penjual upload bukti transfer refund; pembeli konfirmasi.
- Semua bukti tersimpan di storage private, hanya bisa diakses pihak order + admin.

### 5.7 Pembelian, penyesuaian harga, pengiriman
- Penjual upload foto struk/nota per order (bukti barang benar-benar dibeli).
- Penyesuaian harga: penjual mengisi harga aktual per item → sistem menghitung selisih → pembeli **setuju & bayar selisih** atau **tolak & refund item**.
- Pembeli klik "Pesanan diterima"; jika tidak, otomatis setelah N hari.

### 5.7a Metode penerimaan barang: Ambil di tempat atau Dikirim
Penjual mengaktifkan metode yang tersedia per trip; pembeli memilih **satu** saat checkout.

| | **Ambil di tempat (pickup)** | **Dikirim (ekspedisi)** |
|---|---|---|
| Disiapkan penjual | 1+ **titik ambil**: nama, alamat lengkap, kota, catatan patokan, jam operasional, (opsional) koordinat untuk tautan peta OSM | Kurir yang dilayani (JNE, J&T, SiCepat, dll — teks), kota asal pengiriman |
| Dipilih pembeli | Titik ambil | Alamat dari buku alamat |
| Ongkir | Rp0 | **Mode manual (sekarang):** penjual input ongkir setelah barang ditimbang, pembeli bayar sebagai penyesuaian. **Mode API (nanti):** ongkir dihitung otomatis saat checkout |
| Setelah barang dibeli | Penjual set **jadwal siap diambil** → status `ready_for_pickup` → notifikasi ke pembeli | Penjual input kurir + no. resi (+ foto paket) → status `shipped`. **Mode API:** resi & label dibuat otomatis |
| Bukti serah terima | Sistem membuat **kode ambil 6 digit** (acak, unik per order, tampil hanya di halaman order pembeli). Saat bertemu, penjual memasukkan kode → status `delivered`. Kode salah 5× → terkunci, hubungi admin | Pembeli klik "Diterima", atau otomatis N hari setelah `shipped`. **Mode API:** status ikut tracking kurir |
| Tidak diambil | Pengingat H+1 & H+3; lewat batas (default 7 hari, diatur admin) → penjual boleh membuka dispute | — |
| Tracking | Tidak perlu | **Manual:** link ke situs kurir. **API:** riwayat tracking tampil di halaman order |

Tambahan pada state machine §4: `purchased → ready_for_pickup → delivered` (pickup) di samping `purchased → shipped → delivered` (kirim).

Fitur **buku alamat** pembeli: label (Rumah/Kantor), nama penerima, no. HP, provinsi, kota, kecamatan, kode pos, alamat lengkap, alamat utama. Alamat disalin sebagai *snapshot* ke order supaya perubahan alamat tidak mengubah order lama.

### 5.8 Chat realtime
Tipe percakapan:
| Tipe | Peserta | Dibuat dari |
|---|---|---|
| `buyer_seller` | pembeli + penjual | tombol "Chat penjual" di trip/produk/order |
| `support` | user (pembeli/penjual) + admin | menu "Hubungi Admin" |
| `dispute` | pembeli + penjual + admin | otomatis saat dispute dibuka |

Fitur:
- Kirim teks & gambar (maks 2 MB), tampil realtime via Reverb.
- Indikator **terbaca** (`read_at`), jumlah pesan belum dibaca di navbar.
- Lampirkan kartu produk/order dalam chat (referensi `order_id`/`product_id`).
- Riwayat chat tersimpan; tidak bisa dihapus permanen oleh user (untuk bukti sengketa), hanya "sembunyikan dari tampilan saya".
- Laporkan pesan → masuk antrean moderasi admin.
- Blokir user (pembeli/penjual saling blokir).
- Rate limit: maks ±30 pesan/menit per user (mencegah spam).
- Admin **tidak** membaca chat pribadi kecuali chat itu dilaporkan atau terkait dispute; akses tersebut dicatat di audit log.
- Fallback polling bila websocket tidak tersedia.

### 5.9 Notifikasi in-app
Event yang memicu notifikasi (lonceng + badge, realtime via Reverb):
- Penjual yang di-follow membuka trip baru / trip ke kota yang dilanggani.
- Trip yang pernah dibookmark akan tutup dalam 24 jam.
- Perubahan status order, penyesuaian harga, bukti bayar ditolak/diterima.
- Pesan chat baru (saat tidak sedang membuka percakapan itu).
- Hasil verifikasi penjual, laporan, dispute.
- (Opsional) duplikat ke email jika SMTP aktif.

### 5.10 Review bintang & ulasan
**Siapa & kapan**
- Hanya pembeli dengan order berstatus `delivered`/`completed` yang bisa memberi review — **satu review per order** (mencegah review palsu).
- Batas waktu memberi review: 30 hari setelah diterima. Boleh **edit satu kali** dalam 7 hari.
- Memberi review membuat order langsung `completed`.

**Isi review**
| Bagian | Wajib | Keterangan |
|---|:-:|---|
| Bintang keseluruhan | ✅ | 1–5 ★ |
| Bintang per aspek | – | Kesesuaian barang, Komunikasi, Ketepatan waktu, Pengemasan (khusus dikirim) — masing-masing 1–5 ★ |
| Ulasan teks | – | maks 1.000 karakter, wajib jika bintang ≤ 2 (agar penjual tahu masalahnya) |
| Foto | – | maks 3 foto, 2 MB/foto |
| Tag cepat | – | "Barang original", "Fast response", "Packing rapi", "Sesuai estimasi harga" |
| Anonim | – | Nama ditampilkan tersamar (mis. "h***d") |

**Tampilan**
- Kartu trip & profil penjual: **rata-rata bintang (1 desimal) + jumlah ulasan**, mis. ★ 4.8 (126).
- Profil penjual: grafik distribusi bintang 5→1, rata-rata per aspek, filter ulasan (bintang, ada foto, terbaru), urutkan terbaru/terbantu.
- Badge otomatis: "Jastiper Terpercaya" (rata-rata ≥ 4.7, ≥ 20 order selesai, tingkat dispute < 3%).
- Rata-rata disimpan di `seller_profiles` (`rating_avg`, `rating_count`) dan dihitung ulang saat review dibuat/diubah/disembunyikan, supaya halaman daftar tidak menghitung ulang setiap kali dibuka.

**Interaksi**
- Penjual bisa **membalas** setiap ulasan satu kali.
- Pengguna lain bisa menandai "Membantu".
- Ulasan bisa dilaporkan; admin bisa menyembunyikan (tidak menghapus) ulasan yang melanggar — ulasan tersembunyi tidak dihitung di rata-rata.
- (Opsional) penjual memberi rating ke pembeli (tepat bayar, mudah dihubungi) — hanya terlihat oleh penjual lain.

**Profil penjual juga menampilkan:** jumlah trip selesai, tingkat order selesai, rata-rata waktu respons chat.

### 5.11 Laporan & dispute
- **Laporan**: target bisa user/trip/produk/pesan/ulasan; alasan (penipuan, barang terlarang, spam, kasar, lainnya) + bukti.
- **Dispute**: dibuka dari order (barang tidak sesuai, tidak sampai, penjual tidak merespons). Admin melihat riwayat status, bukti bayar, struk, chat; memutuskan `completed` atau `refunded`, keputusan tercatat.

### 5.12 Admin — keamanan & manajemen
**Dashboard**: jumlah user, penjual aktif, trip open, order per status, laporan terbuka, dispute terbuka, grafik order mingguan.

**Manajemen user**: cari, detail, riwayat; suspend sementara (dengan tanggal), ban permanen, reset password, paksa logout, ubah role.

**Verifikasi penjual**: antrean pengajuan, lihat dokumen, setujui/tolak.

**Moderasi konten**: sembunyikan trip/produk/ulasan; daftar kata & kategori terlarang (mis. obat keras, senjata, satwa dilindungi, barang ilegal); antrean konten yang tertahan otomatis.

**Keamanan**:
- Rate limit login (mis. 5 percobaan/menit per IP+email) dan lockout sementara.
- Log login (IP, user-agent, waktu, berhasil/gagal); deteksi banyak gagal.
- **Audit log** semua aksi admin dan perubahan penting (status order, verifikasi, ban).
- ~~2FA wajib untuk admin~~ (2FA admin dihapus 4 Des 2026 atas keputusan pemilik).
- Pengaturan: batas ukuran upload, batas waktu bayar/auto-terima/komplain, aktif/nonaktif registrasi penjual, mode maintenance.

**Master data**: kategori, kota (import dari seeder), bank.

**Support**: inbox chat dari pembeli/penjual, status percakapan (open/closed).

**Integrasi** (lihat §5.13): pilih driver pembayaran (`manual` / `midtrans` / `xendit`) dan driver pengiriman (`manual` / `rajaongkir` / `biteship`), lihat status koneksi (key terisi atau belum), dan log webhook. API key **tidak** disimpan/ditampilkan di panel — tetap di `.env`.

### 5.13 Integrasi siap-pasang (template API)
Tujuan: **web sudah lengkap dan berjalan dengan mode manual**. Saat API dibeli, cukup isi key di `.env`, lengkapi isi kelas driver yang sudah disiapkan, lalu ganti `PAYMENT_DRIVER` / `SHIPPING_DRIVER`. Controller, halaman, tabel, dan alur order **tidak perlu diubah**.

#### Pola desain: Contract + Driver
```mermaid
flowchart LR
    C[CheckoutController /<br/>OrderService] --> P[PaymentGateway<br/>interface]
    P --> PM[ManualPaymentGateway<br/>AKTIF sekarang]
    P --> PMT[MidtransPaymentGateway<br/>template]
    P --> PX[XenditPaymentGateway<br/>template]
    C --> S[ShippingProvider<br/>interface]
    S --> SM[ManualShippingProvider<br/>AKTIF sekarang]
    S --> SR[RajaOngkirShippingProvider<br/>template]
    S --> SB[BiteshipShippingProvider<br/>template]
    W[WebhookController] --> P
    W --> S
```
Driver dipilih di `AppServiceProvider` berdasarkan config, sehingga kode lain hanya mengenal interface.

#### Struktur folder
```text
app/
  Contracts/
    PaymentGateway.php
    ShippingProvider.php
  Services/
    Payment/
      ManualPaymentGateway.php        # aktif: transfer + upload bukti
      MidtransPaymentGateway.php      # template, method berisi TODO
      XenditPaymentGateway.php        # template
      PaymentResult.php               # DTO hasil
    Shipping/
      ManualShippingProvider.php      # aktif: ongkir & resi input penjual
      RajaOngkirShippingProvider.php  # template (cek ongkir)
      BiteshipShippingProvider.php    # template (ongkir + order kurir + tracking)
      ShippingRate.php                # DTO tarif
      TrackingEvent.php               # DTO tracking
  Http/Controllers/Webhooks/
    PaymentWebhookController.php      # route sudah ada, verifikasi signature
    ShippingWebhookController.php
config/
  payment.php                         # driver + key dari env
  shipping.php
tests/Feature/Integrations/           # test memakai driver fake
```

#### Kontrak (method yang wajib diisi tiap driver)
**`PaymentGateway`**
| Method | Fungsi | Manual (sekarang) | API (nanti) |
|---|---|---|---|
| `createPayment(Order $order): PaymentResult` | Membuat tagihan | Mengembalikan instruksi transfer ke rekening penjual | Membuat transaksi (Snap token / invoice URL / VA number) |
| `getStatus(Payment $payment): string` | Cek status | Membaca status verifikasi penjual | Memanggil API status transaksi |
| `handleWebhook(Request $request): ?Payment` | Notifikasi dari gateway | Tidak dipakai | Verifikasi signature → update `payments` & status order |
| `refund(Payment $payment, int $amount): PaymentResult` | Refund | Penjual upload bukti refund | API refund (jika didukung gateway) |
| `supportsAutoVerification(): bool` | Apakah butuh konfirmasi manual | `false` | `true` |

**`ShippingProvider`**
| Method | Fungsi | Manual (sekarang) | API (nanti) |
|---|---|---|---|
| `getRates(origin, destination, weightGram, couriers[]): ShippingRate[]` | Cek ongkir | Kosong → ongkir diisi penjual nanti | Daftar tarif per kurir/layanan saat checkout |
| `createShipment(Order $order): Shipment` | Buat pengiriman | Penjual input kurir + resi | Booking kurir, resi & label otomatis |
| `track(Shipment $shipment): TrackingEvent[]` | Tracking | Link ke situs kurir | Riwayat tracking dari API |
| `handleWebhook(Request $request): ?Shipment` | Update status | Tidak dipakai | Update status `shipped/delivered` otomatis |

Template driver API berisi struktur method lengkap + komentar langkah, dan melempar `IntegrationNotConfiguredException` bila key kosong — sehingga salah konfigurasi langsung ketahuan, bukan diam-diam gagal.

#### `.env` yang sudah disiapkan
```dotenv
PAYMENT_DRIVER=manual          # manual | midtrans | xendit
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
MIDTRANS_IS_PRODUCTION=false
XENDIT_SECRET_KEY=
XENDIT_WEBHOOK_TOKEN=

SHIPPING_DRIVER=manual         # manual | rajaongkir | biteship
RAJAONGKIR_API_KEY=
BITESHIP_API_KEY=
SHIPPING_ORIGIN_DEFAULT=       # kode kota/area asal default
```

#### Kolom database yang sudah disiapkan (diisi null selama mode manual)
- `payments`: `provider` (`manual`/`midtrans`/...), `provider_ref` (order id/invoice id gateway), `payment_url`, `va_number`, `expires_at`, `raw_response` (json).
- `shipments`: `provider`, `courier_code`, `service_code`, `provider_ref`, `label_url`, `tracking_events` (json), `last_tracked_at`.
- `webhook_logs`: `id`, `source` (`payment`/`shipping`), `provider`, `event`, `payload` (json), `signature_valid`, `processed_at`, `error`, `created_at` — untuk debugging & audit.
- `cities`/`addresses`: kolom `rajaongkir_city_id` & `biteship_area_id` nullable, untuk mapping wilayah saat API aktif.

#### Route yang sudah ada
| Route | Keterangan |
|---|---|
| `POST /webhooks/payment/{provider}` | Dikecualikan dari CSRF, **wajib** verifikasi signature/token, idempoten (event yang sama tidak diproses dua kali, dicek via `provider_ref` + status) |
| `POST /webhooks/shipping/{provider}` | Sama |
| `GET /payment/{order}/finish` | Halaman kembali dari halaman bayar gateway (status tetap diambil dari webhook/API, bukan dari parameter URL) |

#### Checklist saat API sudah dibeli
1. Isi key di `.env` (mode sandbox dulu).
2. Lengkapi method di driver template (ikuti komentar TODO + dokumentasi resmi provider).
3. Daftarkan URL webhook di dashboard provider.
4. Jalankan test integrasi dengan sandbox.
5. Ubah `PAYMENT_DRIVER` / `SHIPPING_DRIVER`, `php artisan config:cache`.
6. Uji 1 transaksi nyata nominal kecil, cek `webhook_logs`.

---

## 6. Tech stack gratis

| Lapisan | Pilihan | Alasan |
|---|---|---|
| Backend | **Laravel** (versi stabil terbaru, minimal 11 karena Reverb) | Sudah Anda kuasai; Auth, Queue, Notification, Broadcasting sudah built-in |
| PHP | 8.2+ | Syarat Laravel versi baru |
| Database | **SQLite** (file `database/database.sqlite`) | Tanpa XAMPP/server database; mudah dipindah. MySQL 8/MariaDB tetap didukung lewat `DB_CONNECTION` |
| Frontend | **Blade + Livewire 3 + Alpine.js** (atau Blade + Alpine saja) | Tidak perlu SPA terpisah; Livewire mudah untuk form & polling fallback |
| CSS | **Tailwind CSS** (bawaan Breeze) | |
| Auth | **Laravel Breeze** | Gratis, tanpa API (Fortify/2FA tidak dipakai) |
| Realtime | **Laravel Reverb** + **Laravel Echo** + `pusher-js` | `pusher-js` hanya library klien protokol, **bukan** layanan Pusher berbayar |
| Queue | Driver `database` | Tanpa Redis pun jalan; Redis opsional |
| Scheduler | `php artisan schedule:work` / cron | Tutup trip otomatis, auto-terima order |
| Storage | Disk lokal (`public` untuk foto produk, `local`/private untuk bukti bayar & KTP) | |
| Email | Driver `log` (dev), SMTP (prod, opsional) | Notifikasi in-app disalin ke email bila admin menyalakan `mail_notifications` |
| Test | PHPUnit/Pest bawaan Laravel | |
| Dev lokal | `php artisan serve` (folder bebas, tidak harus `htdocs`) | |

Proses yang harus berjalan di server:
```bash
php artisan serve          # atau Nginx/Apache + PHP-FPM
php artisan reverb:start   # websocket
php artisan queue:work     # broadcast & notifikasi
php artisan schedule:work  # job terjadwal
```

---

## 7. Skema database

```mermaid
erDiagram
    users ||--o| seller_profiles : has
    users ||--o{ trips : creates
    trips ||--o{ products : contains
    trips ||--o{ orders : receives
    users ||--o{ orders : places
    orders ||--o{ order_items : has
    products ||--o{ order_items : referenced
    orders ||--o{ payments : has
    orders ||--o{ order_status_histories : logs
    orders ||--o| shipments : has
    orders ||--o| reviews : gets
    orders ||--o| disputes : may_have
    conversations ||--o{ conversation_participants : has
    users ||--o{ conversation_participants : joins
    conversations ||--o{ messages : contains
    users ||--o{ follows : follows
    users ||--o{ city_subscriptions : subscribes
    cities ||--o{ trips : destination
    users ||--o{ reports : files
```

### Tabel inti
| Tabel | Kolom penting |
|---|---|
| `users` | id, name, email (unique), phone, password, role enum(`buyer`,`seller`,`admin`), avatar, city_id, status enum(`active`,`suspended`,`banned`), suspended_until, two_factor_secret, timestamps |
| `seller_profiles` | user_id (unique), shop_name, bio, rating_avg (decimal 2,1), rating_count, completed_orders_count, bank_name, bank_account_no, bank_account_name, verification_status enum(`pending`,`approved`,`rejected`), rejection_reason, id_document_path (private), selfie_path (private), verified_at, verified_by |
| `cities` | id, province_name, name, type (kota/kab), code (kode wilayah) |
| `categories` | id, name, slug, is_restricted |
| `trips` | id, seller_id, title, origin_city_id, destination_city_id, depart_date, return_date, close_order_at, estimated_arrival_date, quota_orders, quota_weight_gram, shipping_methods (json), fee_policy, description, cover_path, status, cancel_reason, timestamps, soft deletes |
| `products` | id, trip_id, category_id, name, description, estimated_price, jastip_fee, quota, sold_count, weight_gram, variants (text), status (`active`,`held`,`hidden`), timestamps |
| `product_images` | id, product_id, path, sort |
| `carts` / `cart_items` | (atau simpan di session untuk MVP) user_id, trip_id, product_id, qty, variant, note |
| `orders` | id, code (unik, mis. JT-20261203-0001), buyer_id, trip_id, seller_id, status, subtotal_estimated, fee_total, shipping_cost, adjustment_total, grand_total, fulfillment_method enum(`pickup`,`delivery`), pickup_point_id (nullable), address_snapshot (json, nullable), note, payment_due_at, delivered_at, completed_at, timestamps |
| `order_items` | id, order_id, product_id, product_name_snapshot, variant, qty, estimated_price, actual_price (nullable), jastip_fee, receipt_photo_path |
| `order_status_histories` | id, order_id, from_status, to_status, actor_id, note, created_at |
| `payments` | id, order_id, type enum(`payment`,`adjustment`,`refund`), amount, proof_path (private), status enum(`waiting`,`accepted`,`rejected`), rejection_reason, verified_by, verified_at |
| `shipments` | id, order_id, method enum(`pickup`,`delivery`), courier, tracking_no, shipping_cost, package_photo_path, pickup_point_id, ready_for_pickup_at, pickup_code_hash, pickup_code_attempts, shipped_at, delivered_at + kolom integrasi §5.13 |
| `pickup_points` | id, seller_id, name, address, city_id, landmark_note, opening_hours, latitude, longitude (nullable), is_active |
| `trip_pickup_points` | trip_id, pickup_point_id |
| `addresses` | id, user_id, label, recipient_name, phone, province, city_id, district, postal_code, full_address, is_default |
| `reviews` | id, order_id (unique), buyer_id, seller_id, rating (1–5), rating_accuracy, rating_communication, rating_timeliness, rating_packaging (nullable 1–5), comment, tags (json), is_anonymous, seller_reply, seller_replied_at, edited_at, is_hidden |
| `review_photos` | id, review_id, path |
| `review_helpfuls` | review_id, user_id, unique |
| `webhook_logs` | lihat §5.13 |
| `conversations` | id, type enum(`buyer_seller`,`support`,`dispute`), order_id (nullable), status (`open`,`closed`), last_message_at |
| `conversation_participants` | conversation_id, user_id, last_read_message_id, hidden_at, unique(conversation_id, user_id) |
| `messages` | id, conversation_id, sender_id, body, attachment_path, ref_type/ref_id (kartu produk/order), created_at |
| `blocks` | blocker_id, blocked_id |
| `follows` | follower_id, seller_id, unique |
| `city_subscriptions` | user_id, city_id, unique |
| `bookmarks` | user_id, trip_id |
| `notifications` | tabel bawaan Laravel (`php artisan make:notifications-table`) |
| `reports` | id, reporter_id, reportable_type, reportable_id, reason, description, evidence_path, status (`open`,`reviewing`,`resolved`,`rejected`), handled_by, resolution_note |
| `disputes` | id, order_id, opened_by, reason, description, status, decision (`seller`,`buyer`), decided_by, decision_note |
| `banned_words` | id, word |
| `settings` | key, value |
| `audit_logs` | id, actor_id, action, target_type, target_id, old_values (json), new_values (json), ip, user_agent, created_at |
| `login_attempts` | id, email, ip, success, user_agent, created_at |

Index yang perlu: `trips(status, destination_city_id, close_order_at)`, `orders(buyer_id, status)`, `orders(seller_id, status)`, `messages(conversation_id, id)`, `notifications(notifiable_id, read_at)`.

Uang disimpan sebagai **integer rupiah** (bukan float).

---

## 8. Daftar halaman / route

### Publik
| Halaman | Route |
|---|---|
| Beranda (trip terbaru, filter kota) | `/` |
| Cari trip | `/trips?city=&date=&category=` |
| Detail trip + daftar produk | `/trips/{trip}` |
| Detail produk | `/trips/{trip}/products/{product}` |
| Profil penjual (trip, rating, ulasan) | `/sellers/{user}` |
| Login / Register / Lupa password | `/login`, `/register`, `/forgot-password` |

### Pembeli (auth)
| Halaman | Route |
|---|---|
| Keranjang & checkout | `/cart`, `/checkout/{trip}` |
| Daftar & detail order | `/orders`, `/orders/{order}` |
| Upload bukti bayar, setujui penyesuaian, konfirmasi terima | aksi di `/orders/{order}` |
| Chat | `/chat`, `/chat/{conversation}` |
| Notifikasi | `/notifications` |
| Following, langganan kota, bookmark | `/me/following`, `/me/cities`, `/me/bookmarks` |
| Buku alamat | `/me/addresses` |
| Tulis/edit review | `/orders/{order}/review` |
| Ajukan jadi penjual | `/seller/apply` |
| Profil & keamanan akun | `/profile` |

### Penjual (auth + role seller terverifikasi)
| Halaman | Route |
|---|---|
| Dashboard penjual | `/seller` |
| CRUD trip | `/seller/trips` |
| CRUD produk dalam trip | `/seller/trips/{trip}/products` |
| Order masuk (filter status) | `/seller/orders` |
| Detail order: verifikasi bayar, struk, harga aktual, resi, refund | `/seller/orders/{order}` |
| Ulasan & balasan | `/seller/reviews` |
| CRUD titik ambil | `/seller/pickup-points` |
| Serah terima pickup (input kode 6 digit) | aksi di `/seller/orders/{order}` |

### Admin (auth + role admin)
| Halaman | Route |
|---|---|
| Dashboard | `/admin` |
| Users, detail, suspend/ban | `/admin/users` |
| Verifikasi penjual | `/admin/seller-applications` |
| Moderasi trip/produk/ulasan | `/admin/moderation` |
| Laporan | `/admin/reports` |
| Dispute | `/admin/disputes` |
| Inbox support | `/admin/support` |
| Kategori, kota, kata terlarang | `/admin/master/*` |
| Pengaturan | `/admin/settings` |
| Audit log & log login | `/admin/audit-logs`, `/admin/login-logs` |
| Integrasi (driver aktif, status key, log webhook) | `/admin/integrations` |

### Webhook (tanpa login, diverifikasi signature)
| Route | Keterangan |
|---|---|
| `POST /webhooks/payment/{provider}` | Template §5.13 |
| `POST /webhooks/shipping/{provider}` | Template §5.13 |

### Channel broadcast (Reverb)
| Channel | Otorisasi |
|---|---|
| `private-conversation.{id}` | user adalah peserta percakapan |
| `private-App.Models.User.{id}` | user itu sendiri (notifikasi) |

---

## 9. Kebutuhan non-fungsional & keamanan

### Keamanan (wajib)
| Ancaman | Kontrol |
|---|---|
| IDOR (akses order/chat orang lain via ganti ID) | **Policy** di setiap aksi (`OrderPolicy`, `TripPolicy`, `ConversationPolicy`); otorisasi channel broadcast |
| SQL injection | Eloquent/query builder dengan binding, tanpa `DB::raw` dari input |
| XSS | Blade `{{ }}` (escape otomatis); tidak memakai `{!! !!}` untuk input user, termasuk isi chat |
| CSRF | Middleware CSRF bawaan |
| Mass assignment | `$fillable` eksplisit; `role`, `status` tidak boleh di-fill dari request user |
| Upload berbahaya | Validasi `mimes` + `max`, rename acak, file bukti/KTP di disk **private**, disajikan lewat controller yang mengecek policy |
| Brute force | `RateLimiter` login, lockout, log percobaan |
| Spam chat | Rate limit kirim pesan, fitur blokir & laporkan |
| Webhook palsu (orang lain menandai order "lunas") | Verifikasi signature/token provider, cek ulang status via API, proses idempoten, catat di `webhook_logs` |
| Tebak kode ambil | Kode disimpan sebagai hash, maks 5 percobaan lalu terkunci |
| API key bocor | Hanya di `.env`, tidak di database/log/panel admin, `.env` tidak di-commit |
| Race condition kuota | Transaksi + `lockForUpdate` saat checkout (SQLite: `transaction_mode=IMMEDIATE`) |
| Akun admin dibobol | Password kuat, rate limit login, tidak ada registrasi admin publik, audit log (2FA tidak dipakai — risiko diterima pemilik) |
| Data pribadi bocor | No. HP/alamat hanya tampil ke pihak order; data identitas penjual hanya admin; tidak di-log |
| Transport | HTTPS di production (Let's Encrypt gratis); Reverb lewat `wss://` |

### Performa & keandalan
- Halaman daftar memakai pagination dan eager loading (hindari N+1).
- Gambar dikompres/dibatasi ukurannya saat upload.
- Broadcast & notifikasi lewat queue agar request tidak lambat.
- Backup database harian (salin `database.sqlite` / `sqlite3 .backup`, atau `mysqldump` bila memakai MySQL) via cron — gratis.

### Usability
- Responsif mobile-first (mayoritas pembeli jastip pakai HP).
- Bahasa Indonesia, format rupiah `Rp10.000`, zona waktu `Asia/Jakarta`.
- State kosong, loading, dan error di setiap halaman daftar.

### Aksesibilitas
- Label pada setiap input form, kontras warna cukup, bisa dinavigasi keyboard.

---

## 10. Scope MVP vs nanti + tahapan pengerjaan

### MoSCoW
| Prioritas | Fitur |
|---|---|
| **Must (MVP)** | Auth 3 role, verifikasi penjual, CRUD trip & produk, notifikasi trip baru ke follower/pelanggan kota, keranjang & order per trip, **ambil di tempat (titik ambil + kode 6 digit) & dikirim (resi manual)**, buku alamat, bayar manual + verifikasi, status order lengkap + riwayat, konfirmasi terima, **review bintang (keseluruhan + aspek, foto, balasan penjual)**, chat realtime 3 tipe, notifikasi in-app, admin: user/suspend, moderasi, laporan, audit log, rate limit login, **template integrasi payment & shipping (interface, driver manual aktif, driver API berisi TODO, kolom DB, route webhook, `.env`)** |
| **Should** | Penyesuaian harga aktual, refund, dispute, kata terlarang otomatis, bookmark, auto-close trip & auto-terima order, badge Jastiper Terpercaya |
| **Could** | Request barang custom, DP, statistik penjual, email notifikasi, tautan peta titik ambil, rating penjual ke pembeli |
| **Won't (v1)** | **Mengisi** driver API (menunggu beli API), push notif HP, aplikasi Flutter, jastip luar negeri |

### Tahapan (perkiraan untuk 1 developer)
| Sprint | Isi | Hasil yang bisa didemokan |
|---|---|---|
| 1 | Setup Laravel + Breeze, role, migrasi inti, seeder kota & kategori, layout | Login per role, dashboard kosong |
| 2 | Pengajuan & verifikasi penjual, CRUD trip & produk, upload gambar, halaman publik + filter | Penjual buat trip, pembeli melihat |
| 3 | Buku alamat, titik ambil, keranjang, checkout (pickup/kirim), order, **interface `PaymentGateway` + `ManualPaymentGateway`**, verifikasi bayar, riwayat status | Order sampai `paid` |
| 4 | Reverb + Echo, chat (3 tipe), notifikasi in-app, follow & langganan kota | Chat realtime + notif trip baru |
| 5 | Struk, penyesuaian harga, **interface `ShippingProvider` + `ManualShippingProvider`**, kirim (resi) & pickup (kode 6 digit), konfirmasi terima, scheduler, **review bintang** | Order sampai `completed` + ulasan |
| 5b | **Template driver API** (Midtrans, Xendit, RajaOngkir, Biteship), route webhook, `webhook_logs`, halaman admin Integrasi, test dengan driver fake | Ganti driver di `.env` tanpa ubah kode lain |
| 6 | Admin: user, moderasi, laporan, dispute, audit log, rate limit | Admin bisa mengelola |
| 7 | Hardening keamanan, test, perbaikan UI, deploy | Siap demo/rilis |

Estimasi durasi per sprint (1–2 minggu) sangat bergantung pada waktu yang Anda punya — anggap ini urutan, bukan janji jadwal.

---

## 11. Risiko, aspek hukum, pertanyaan terbuka

### Risiko
| Risiko | Dampak | Mitigasi |
|---|---|---|
| Penjual kabur setelah dibayar | Tinggi | Verifikasi penjual, rating, laporan, dispute, ban; tampilkan "trip selesai" sebagai reputasi |
| Bukti transfer palsu | Sedang | Penjual wajib cek mutasi sebelum konfirmasi; bukti tersimpan untuk sengketa |
| Harga aktual jauh di atas estimasi | Sedang | Alur penyesuaian harga dengan persetujuan pembeli |
| Barang terlarang | Tinggi | Daftar kategori/kata terlarang, moderasi admin, laporan |
| Reverb tidak bisa jalan di hosting | Sedang | Fallback polling; pilih VPS bila butuh realtime penuh |
| Spam/pelecehan di chat | Sedang | Rate limit, blokir, laporkan pesan |

### Aspek hukum (bukan nasihat hukum — cek ke sumber resmi)
- **Escrow/rekber.** Jika platform **menampung uang** pembeli lalu meneruskan ke penjual, itu mendekati aktivitas jasa pembayaran yang di Indonesia diatur Bank Indonesia. Untuk MVP/tugas akhir, aman memakai model **transfer langsung ke penjual** (platform tidak memegang uang). Jika ingin rekber, pakai payment gateway berizin di fase berikutnya.
- **Data pribadi.** Menyimpan identitas (KTP, selfie, no. HP, alamat) terkena **UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi**: minta persetujuan, simpan seperlunya, batasi akses, sediakan penghapusan akun. Pertimbangkan tidak meminta KTP sama sekali di MVP.
- **Jastip luar negeri.** Barang titipan dari luar negeri diperlakukan berbeda oleh Bea Cukai dibanding barang pribadi penumpang. Karena itu v1 fokus **jastip domestik**.
- **Syarat & ketentuan + kebijakan privasi** wajib ada di halaman publik.

### Pertanyaan terbuka
1. Ini untuk **tugas akhir/portofolio** atau benar-benar akan dipakai publik? (Menentukan seberapa ketat verifikasi & hukum.)
2. Platform mengambil **komisi** atau gratis? (Jika ada komisi tanpa payment gateway, penagihannya manual.)
3. Wajib KTP untuk penjual, atau cukup no. HP + selfie + rekening atas nama sendiri?
4. Ongkir ditentukan di awal (flat) atau setelah barang dibeli?
5. Satu order boleh berisi barang dari beberapa trip penjual yang sama? (Rekomendasi: tidak.)

---

## 12. Acceptance criteria & Definition of Done

### Contoh acceptance criteria (format Given–When–Then)
**Trip baru menotifikasi pengikut**
- *Given* pembeli A mengikuti penjual B dan berlangganan kota Bandung,
- *When* B mem-publish trip ke Bandung,
- *Then* A menerima **satu** notifikasi in-app (bukan dua) dalam < 5 detik, dan klik notifikasi membuka detail trip.

**Kuota tidak terlampaui**
- *Given* produk dengan sisa kuota 1,
- *When* dua pembeli checkout bersamaan,
- *Then* hanya satu order berhasil, yang lain mendapat pesan "kuota habis".

**IDOR order**
- *Given* pembeli A login,
- *When* A membuka `/orders/{id}` milik pembeli C,
- *Then* respons 403/404 dan tidak ada data C yang tampil.

**Chat realtime**
- *Given* pembeli dan penjual membuka percakapan yang sama,
- *When* pembeli mengirim pesan,
- *Then* pesan tampil di layar penjual tanpa refresh, dan user lain yang bukan peserta tidak bisa subscribe channel itu.

**Ambil di tempat dengan kode**
- *Given* order pickup berstatus `ready_for_pickup`,
- *When* penjual memasukkan kode 6 digit yang benar,
- *Then* status menjadi `delivered`; kode salah 5× mengunci verifikasi dan memberi tahu admin.

**Review bintang**
- *Given* order berstatus `delivered`,
- *When* pembeli memberi 2 ★ tanpa teks,
- *Then* ditolak (teks wajib untuk ≤ 2 ★); dengan teks → tersimpan, order `completed`, `rating_avg` penjual terbarui; review kedua untuk order yang sama ditolak.

**Template integrasi**
- *Given* `PAYMENT_DRIVER=manual`,
- *When* pembeli checkout,
- *Then* alur transfer manual berjalan; jika driver diganti ke `midtrans` tanpa key, aplikasi menampilkan error konfigurasi yang jelas (bukan halaman rusak tanpa pesan).
- Webhook dengan signature salah → ditolak 403 dan tercatat di `webhook_logs`, status order tidak berubah.

**Transisi status tidak sah ditolak**
- *Given* order berstatus `pending_payment`,
- *When* penjual mencoba mengubah ke `shipped`,
- *Then* ditolak dengan pesan error dan tidak ada riwayat status baru.

### Definition of Done per fitur
- [ ] Acceptance criteria terpenuhi dan diuji (feature test untuk alur kritis: auth, policy, checkout/kuota, transisi status, otorisasi channel).
- [ ] Policy/otorisasi diterapkan dan diuji untuk role yang tidak berhak.
- [ ] Validasi input di server, error & empty state ditangani.
- [ ] Tidak ada data sensitif di log atau folder public.
- [ ] Aksi penting tercatat di audit log / riwayat status.
- [ ] Tampil baik di layar HP.
