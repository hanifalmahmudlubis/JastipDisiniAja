# DESIGN.md — Design System & UI Spec Marketplace Jastip

> Pendamping `PRD-Marketplace-Jastip.md`. Stack UI: **Blade + Livewire + Alpine.js + Tailwind CSS**.
> Semua aset gratis: font Google Fonts, ikon Heroicons/Lucide (MIT), tanpa layanan berbayar.

---

> **REVISI BERLAKU — 9 "Landing jastip" (5 Des 2026):** beranda = landing page berisi katalog ala e-commerce, tapi alurnya jastip.
> Header: logo kiri; menu (Beranda, Cari Jastip), akun, Masuk/Daftar di kanan. Konten rata kiri, lebar `max-w-7xl` (tidak serba di tengah).
> Urutan beranda: **banner admin** (CRUD di `/admin/banners`, geser otomatis tiap 5 detik, bisa digeser manual/tombol, banner
> bawaan bila kosong) → satu kotak cari di bawah banner → chip kota populer → jastip yang buka → barang yang bisa dititip →
> kota tujuan (blok teks) → cara kerja (4 langkah) → ajakan jadi jastiper + angka kepercayaan.
> **Tidak ada ilustrasi/emotikon buatan** (komponen city-art dihapus): kartu memakai foto sampul jastip atau foto galeri yang
> dipilih penjual (`/seller/gallery`, dikaitkan ke jastip), bila tidak ada → blok warna polos berisi nama kota.

> **Tambahan revisi 8 (5 Des 2026) — lebih berwarna (referensi eCommerce Gem):** tambah **biru debu** `mist` (`mist-300` #9DBBD1)
> dan **coral lembut** `coral` (`coral-500` #F2605C) menggantikan emas. Pembagian: navy slate = teks/tombol utama/footer/panel gelap;
> biru debu = latar hero, kotak gambar kartu, bagian galeri; coral = tombol sorot, garis menu aktif & judul seksi, hover, tab aktif;
> beige = banner promo (digradasi dengan coral muda & biru debu). Hero = kotak navy bergaris putus-putus + tombol coral di atas
> biru debu; "Kota tujuan" = pita navy dengan kotak gambar terang. Teks kecil beraksen memakai `coral-700`. Emas hanya bintang rating.
> Header tanpa bar atas dan tanpa ikon cari (satu kotak cari di tengah beranda).
>
> **REVISI BERLAKU — 8 "Etalase" (5 Des 2026, referensi toko elektronik "Zentro"):** tata letak halaman **pembeli & penjual**
> dirombak lebih modern + animasi; **admin** hanya disesuaikan (sidebar gelap beraksen emas). Warna slate+beige di bawah tetap,
> ditambah aksen **emas** (`gold-500` #E8A317; teks kecil pakai `gold-700` #8F6206).
>
> **Pola:** tanpa bar info/ticker di atas dan tanpa ikon cari di header (permintaan pemilik 5 Des 2026; satu-satunya kotak cari ada di tengah beranda) → header: logo
> `JASTIPKU` tipis berjarak lebar di tengah, akun/keranjang kanan, menu di baris kedua dengan garis bawah emas pada menu aktif →
> hero carousel otomatis (teks "JASTIP KE / BANDUNG" naik bergiliran, gambar kota zoom halus, titik penanda emas) →
> kotak cari mengambang → pita nama kota bergerak (huruf outline, terisi saat disorot) → judul seksi `— JASTIP YANG BUKA —`
> bergaris emas → grid kartu (kotak abu muda, gambar zoom saat disorot, tombol bulat jadi emas) → banner promo ("MAU
> BERANGKAT KE LUAR KOTA?" / untuk penjual "Buat jastip baru") → galeri foto dari penjual (CRUD di `/seller/gallery`) → kartu kota tujuan → angka kepercayaan yang menghitung naik →
> footer gelap. Semua gerak dimatikan oleh `prefers-reduced-motion` (carousel berhenti, marquee diam).
>
> **Gambar kota:** `<x-city-art>` memakai **foto** bila ada `public/images/cities/{bandung|jakarta|jogja|bali|medan|surabaya|travel}.jpg|webp|png`
> (lihat README di folder itu); bila tidak ada, ilustrasi SVG buatan sendiri. Foto realistis Gedung Sate belum dibuat otomatis
> karena generator gambar membutuhkan login akun berbayar milik pemilik; letakkan fotonya dan langsung terpakai.

> **Tambahan revisi 7 (5 Des 2026) — slate + beige:** pemilik menambah palet slate biru (#06141B #11212D #253745 #4A5C6A #9BA8AB #CCD0CF).
> Sekarang `ocean`/`ink` = slate (tombol `ocean-900` #06141B, teks `ink-900`, garis `ink-300` #CCD0CF, aksen `ocean-600` #4A5C6A),
> sedangkan `sun` tetap beige hangat #ECE5DB untuk hero & area foto kartu. Tabel hitam/zaitun di bawah diganti nilai slate ini.
>
> **REVISI BERLAKU — 7 "Toko" (arahan pemilik produk: "persis" referensi toko sepatu modern, warna & huruf juga):**
> menggantikan warna & huruf revisi "Hutan". Tata letak revisi 6 (hero bersudut besar, katalog geser, kartu kota,
> footer 4 kolom, tombol pil) tetap. Aksesibilitas, komponen, alur, dan aturan role tetap berlaku.
>
> **Warna** — nama token Tailwind tetap, nilainya diganti di `tailwind.config.js`:
>
> | Token | Nilai utama | Peran |
> |---|---|---|
> | `ocean` | `900 #151515` (hitam), `600 #3A3A36` (zaitun gelap) | Tombol pil hitam, teks aksi, baris kedua judul hero |
> | `sun` | `200 #ECE5DB`, `100 #F5F1EB` (beige hangat) | Latar hero, area "foto" kartu, chip, menu aktif |
> | `ink` | `900 #151515`, `50 #FAFAF8` | Teks, garis tepi, latar halaman |
> | `bloom` | `700 #7D312C` | **Hanya** error & aksi berbahaya |
> | emas `#E5A100` | nilai arbitrer | **Hanya** bintang rating |
>
> **Huruf:** judul *Archivo* lebar (`font-stretch: 112%`, extrabold, kapital); teks *Inter*.
>
> **Ilustrasi kota** (`<x-city-art :city>`, SVG buatan sendiri — gratis, tajam, ikut warna tema) mengisi area "foto"
> kartu jastip, hero detail, dan kartu kota: Bandung = Gedung Sate, Jakarta = Monas, Yogyakarta = Tugu,
> Bali/Denpasar = candi bentar, Medan = Istana Maimun, Surabaya = Tugu Pahlawan, kota lain = koper & pesawat.
> Kartu produk tanpa foto memakai ilustrasi tas belanja. Tambah kota baru di komponen itu + `CityArtTest`.

> **Revisi "Hutan" (warna & huruf digantikan revisi 7 di atas; tata letaknya tetap berlaku):** warna dari gambar palet hijau,
> tata letak dari gambar toko sepatu modern. Menggantikan revisi "Butik" dan semua revisi sebelumnya untuk warna,
> huruf, bentuk, dan tata letak halaman utama. Aksesibilitas, komponen, alur, dan aturan role tetap berlaku.
>
> **Warna (enam hijau referensi)** — nama token Tailwind tetap, nilainya diganti di `tailwind.config.js`:
>
> | Token | Nilai utama | Peran |
> |---|---|---|
> | `ocean` | `900 #051F20`, `800 #0B2B26`, `700 #163832`, `600 #235347` | Tombol utama (`ocean-900`), kartu kota gelap, panel login, link/aksen (`ocean-600`) |
> | `sun` | `200 #DAF1DE`, `400 #8EB69B` | Latar hero & area "foto" kartu (mint), chip, menu aktif |
> | `ink` | `900 #051F20`, abu kehijauan, latar putih | Teks, garis tepi `ink-200`, latar halaman putih |
> | `bloom` | `700 #7D312C` | **Hanya** error, aksi berbahaya, sisa kuota/waktu kritis |
>
> Test `test_views_only_use_the_three_color_palette` menolak palet Tailwind lain di view.
>
> **Huruf:** *Archivo* satu keluarga — judul besar `font-extrabold uppercase` rapat (dengan `word-spacing` agar tetap terbaca),
> teks biasa 400–600.
>
> **Bentuk:** sudut besar (kartu `rounded-2xl` 20px, hero `rounded-3xl` 28px), tombol & chip pil (`rounded-full`),
> kartu putih bergaris `ink-200`, tanpa bayangan berat, tanpa gradasi dekoratif.
>
> **Tata letak beranda (gambar 2):** header putih (logo kiri, menu tengah, pil "Masuk" & pil gelap "Keranjang (n)" kanan) →
> hero mint: judul kapital besar, kotak cari pil + tombol bulat, chip kota populer, widget kepercayaan dari data nyata
> (jumlah jastiper terverifikasi, rating, pesanan selesai) | kanan: jastip unggulan + tiga kartu keunggulan →
> katalog geser dengan tombol ‹ › → kartu kota tujuan hijau tua → bar ajakan jadi jastiper → footer 4 kolom.
> Kartu jastip/produk: kartu putih, area mint sebagai "foto" + chip waktu, judul, keterangan, tombol bulat gelap.
>
> **Hindari:** gradasi/blob/animasi hias, warna di luar enam hijau (kecuali `bloom` untuk error), angka karangan di widget kepercayaan.

> **Revisi "Butik" (digantikan revisi 6 di atas):**
> menggantikan revisi "Tiket Jastip" dan semua revisi sebelumnya untuk warna, huruf, dan gaya. Aksesibilitas,
> komponen, dan alur tetap berlaku.
>
> **Palet (dari referensi)** — nama token Tailwind tetap, nilainya diganti (`tailwind.config.js`):
>
> | Token | Hex utama | Peran |
> |---|---|---|
> | `ocean` (petrol) | `ocean-600` `#285570` | Aksi: tombol, link, bar atas, hero beranda, panel login |
> | `sun` (pasir) | `sun-200` `#e3ded7` | Latar "foto" kartu jastip & produk, blok ajakan, sorotan |
> | `ink` (arang/kertas) | `ink-900` `#333333`, `ink-300` `#cbcac7`, `ink-50` `#faf7f6` | Teks, garis tepi, latar halaman |
> | `bloom` (karat redup) | `bloom-700` `#7C3828` | **Hanya** error, aksi berbahaya, sisa kuota/waktu kritis |
>
> Test `test_views_only_use_the_three_color_palette` menolak palet Tailwind lain di view.
>
> **Huruf:** *Bodoni Moda* (`font-display`, berbobot normal; miring untuk nama kota & logo) untuk judul;
> *Jost* (`font-sans`) untuk teks. Menu, tombol, dan link sekunder memakai huruf kapital kecil berjarak
> (`text-[0.72rem] uppercase tracking-[0.14em]`) seperti referensi — **hanya** di elemen navigasi/aksi, bukan label konten.
>
> **Bentuk:** sudut hampir siku (radius 2–4px via token), tanpa bayangan (kecuali dropdown/toast/modal), garis tepi `ink-300`.
>
> **Pola utama:** header = bar petrol tipis + menu kiri, logo serif miring di tengah, ikon kanan. Kartu jastip & produk
> seperti katalog pakaian: blok pasir sebagai "foto" (rute kota dalam serif miring / foto produk), keterangan kecil di bawah.
> Detail jastip seperti halaman produk: blok pasir besar kiri, judul serif + tabel rincian bergaris kanan.
>
> **Hindari:** gradasi, blob, animasi hias, panah "→", label kapital di atas judul konten, warna di luar palet.
> Navigasi per role dan aturan akses tetap seperti revisi 4 Des (lihat CLAUDE.md).

> **Revisi "Tiket Jastip" 4 Des 2026 (digantikan revisi 5 di atas):** desain dirombak total agar terasa
> dibuat manusia, bersih, dan tidak ribet. Bagian ini **menggantikan** §2.1 (warna), §2.2 (huruf), §2.6 (animasi)
> dan revisi 3 Des di bawah. Bagian lain (aksesibilitas, komponen, alur) tetap berlaku.
>
> **Tiga warna cerah saja** + netral (token di `tailwind.config.js`; test `test_views_only_use_the_three_color_palette`
> menolak palet lain di view):
>
> | Skala | Merek | Peran |
> |---|---|---|
> | `ocean` (biru tiket) | `ocean-600` `#2D5BFF` | Aksi: tombol utama, link, menu aktif, kode kota tujuan |
> | `sun` (kuning stiker) | `sun-400` `#FFCB1F` | Sorotan: hero beranda, stiker "Tutup dalam…", potongan tiket, tombol `accent` (teks `ink-900`) |
> | `bloom` (merah muda) | `bloom-400` `#FF5C9A` | Perhatian: < 24 jam tutup, kuota hampir habis, notifikasi, tombol/status bahaya (`bloom-700`) |
> | `ink` (netral tinta) | `ink-900` `#1D2140` | Teks, garis tepi, latar `ink-50` — bukan "warna" |
>
> **Huruf:** *Bricolage Grotesque* (`font-display`) untuk judul, kode kota, angka besar; *Figtree* (`font-sans`) untuk teks.
>
> **Elemen identitas (satu-satunya yang "berani"):** kartu jastip & hero detail berbentuk **boarding pass** — kode kota
> ala bandara (`Palette::code()`: KNO, BDO, JOG, DPS, …), garis titik + pesawat, garis sobek, potongan tiket kuning.
> Selebihnya tenang: kartu putih bergaris `ink-200`, tanpa bayangan (kecuali dropdown/toast/modal), tanpa gradasi,
> radius kecil (`rounded-lg` kontrol, `rounded-xl`/`14px` kartu, `20px` blok besar).
>
> **Hindari (ciri desain "AI"):** label huruf kapital di atas judul, panah "→" di akhir link, gradasi dekoratif,
> blob melayang, animasi muncul di setiap bagian, kartu identik dengan bayangan abu-abu, latar krem + aksen terakota.
> Gerak hanya sebagai respon aksi pengguna (buka menu, konfirmasi).
>
> **Navigasi per role:** tamu (Beranda, Cari Jastip) · pembeli (+ Pesanan Saya, Chat, keranjang) · penjual (Toko Saya,
> Pesanan Masuk, Jastip Saya, Chat; tombol **Buat Jastip Baru** selalu di atas menu) · admin (sidebar dikelompokkan:
> Perlu ditangani / Data / Sistem, dengan badge antrean). Penjual & admin tidak melihat tombol pesan/keranjang.

> **Revisi 3 Des 2026 (digantikan revisi 4 Des di atas):** tampilan harus **modern, berwarna, dan penuh animasi** (geser/slide, muncul bertahap, melayang). Revisi ini **menggantikan** batasan "palet tenang" di §2.1 dan menambah §2.6 *Gerak & animasi*. Yang tetap: kontras teks ≥ 4.5:1 (WCAG AA), status tidak hanya ditandai warna, dan semua animasi dimatikan saat `prefers-reduced-motion: reduce`.

## 1. Prinsip desain

1. **Mobile-first.** Mayoritas pembeli jastip membuka dari HP. Desain mulai dari lebar 360px, lalu melebar.
2. **Kepercayaan di depan.** Rating bintang, badge terverifikasi, jumlah trip selesai selalu terlihat di dekat tombol order/bayar.
3. **Waktu itu penting.** Trip punya batas tutup — countdown dan tanggal harus menonjol.
4. **Status selalu jelas.** Setiap order menampilkan status saat ini, langkah berikutnya, dan siapa yang harus bertindak.
5. **Identitas sendiri.** Terinspirasi pola marketplace umum, tapi **tidak meniru** warna/logo/tata letak Shopee.

---

## 2. Design tokens

### 2.1 Warna
Pakai palet bawaan Tailwind supaya tidak perlu konfigurasi warna kustom.

| Token | Tailwind | Hex | Dipakai untuk |
|---|---|---|---|
| `primary` | `teal-700` | `#0F766E` | Tombol utama, link, header aktif (kontras dengan putih ≈ 5.5:1, lolos AA) |
| `primary-hover` | `teal-800` | `#115E59` | Hover/pressed tombol utama |
| `primary-soft` | `teal-50` | `#F0FDFA` | Latar badge/kartu terpilih |
| `accent` | `amber-500` | `#F59E0B` | Countdown, bintang rating, highlight promo — **teks di atasnya gelap**, bukan putih |
| `text` | `stone-900` | `#1C1917` | Teks utama |
| `text-muted` | `stone-600` | `#57534E` | Teks sekunder, meta |
| `border` | `stone-200` | `#E7E5E4` | Garis kartu & input |
| `surface` | `white` | `#FFFFFF` | Kartu |
| `background` | `stone-50` | `#FAFAF9` | Latar halaman |
| `success` | `green-700` | `#15803D` | Lunas, selesai |
| `warning` | `amber-700` | `#B45309` | Menunggu, perlu tindakan |
| `danger` | `red-700` | `#B91C1C` | Batal, ditolak, dispute, hapus |
| `info` | `sky-700` | `#0369A1` | Dikirim, informasi |

Aturan: warna **tidak boleh** menjadi satu-satunya penanda (badge status selalu berisi teks).

**Tambahan revisi — palet berwarna (semua dari palet bawaan Tailwind):**

| Token | Tailwind | Dipakai untuk |
|---|---|---|
| `gradient-primary` | `from-teal-700 to-cyan-700` | Tombol utama, header aktif, CTA (teks putih, kontras ≥ 5:1) |
| `gradient-secondary` | `from-violet-700 to-fuchsia-700` | Aksen penjual, badge "Jastiper Terpercaya", sorotan |
| `gradient-hero` | `from-teal-700 via-cyan-700 to-violet-700` (animasi geser) | Latar hero — teks putih di atasnya kontras ≥ 4.5:1 (strip header 4px boleh 500/600 karena dekoratif tanpa teks) |
| `gradient-card` | `Palette::gradient()` — selalu stop 700/800 | Strip kartu trip, avatar inisial |
| `hot` | `rose-600` / `rose-50` | "Segera tutup", kuota menipis |
| `chip-*` | pasangan `{hue}-100` + `{hue}-800` (teal, sky, violet, fuchsia, amber, lime, rose, orange) | Chip kota/kategori — warna diambil bergiliran dari nama |
| `blob-*` | `teal-200`, `violet-200`, `amber-200` blur 3xl, opasitas 40–60% | Dekorasi latar yang melayang pelan |

Status order/trip tetap memakai peta warna §4 (semantik tidak berubah).

### 2.2 Tipografi
- Font: **Plus Jakarta Sans** (Google Fonts, gratis) — fallback `ui-sans-serif, system-ui`.
- Angka harga memakai `tabular-nums` agar sejajar.

| Peran | Kelas Tailwind | Ukuran |
|---|---|---|
| Display (hero beranda) | `text-2xl md:text-4xl font-bold` | 24 / 36px |
| H1 halaman | `text-xl md:text-2xl font-bold` | 20 / 24px |
| H2 seksi | `text-lg font-semibold` | 18px |
| Body | `text-sm md:text-base` | 14 / 16px |
| Caption/meta | `text-xs text-stone-600` | 12px |
| Harga | `text-base md:text-lg font-bold tabular-nums` | 16 / 18px |

### 2.3 Spasi, radius, bayangan
| Token | Nilai |
|---|---|
| Gutter halaman | `px-4` (16px) mobile, `px-6` tablet, kontainer `max-w-6xl` desktop |
| Jarak antar seksi | `space-y-6` / `space-y-8` |
| Padding kartu | `p-4` |
| Radius | kartu `rounded-xl`, tombol & input `rounded-lg`, badge `rounded-full` |
| Bayangan | kartu `shadow-sm`, modal `shadow-xl` |
| Target sentuh minimal | 44×44px (`h-11` untuk tombol) |

### 2.4 Breakpoint
`sm 640` · `md 768` · `lg 1024` · `xl 1280` (default Tailwind).

### 2.5 Ikon
Heroicons (outline 24px untuk navigasi, solid 20px untuk dalam tombol). Ikon tanpa teks wajib `aria-label`.

### 2.6 Gerak & animasi (revisi)
| Pola | Kelas/utilitas | Durasi | Dipakai di |
|---|---|---|---|
| Masuk halaman | `animate-fade-up` + `.stagger` (jeda 60ms per anak) | 500ms ease-out | Isi `<main>`, daftar kartu |
| Muncul saat di-scroll | `x-intersect` → `.reveal-in` (geser dari bawah/samping) | 600ms | Seksi beranda, daftar produk |
| Geser horizontal | `animate-slide-in-right` / `-left` | 400ms | Toast, drawer, panel filter mobile |
| Membesar | `animate-scale-in` | 200ms | Modal, dropdown |
| Melayang | `animate-float` | 6s loop | Blob latar, ilustrasi hero |
| Gradasi bergerak | `animate-gradient-x` + `bg-[length:200%_200%]` | 8s loop | Hero, strip header |
| Shimmer | `.skeleton` | 1.5s loop | Loading skeleton |
| Interaksi | `hover:-translate-y-1 hover:shadow-lg`, `active:scale-[0.97]` | 150–200ms | Kartu, tombol |
| Indikator aktif | pill yang bergeser (`transition-all`) | 250ms | Bottom nav, tab status |

Semua animasi otomatis nonaktif pada `prefers-reduced-motion: reduce` (aksesibilitas, §7).

---

## 3. Komponen

Setiap komponen dibuat sebagai **Blade component** di `resources/views/components/` agar konsisten.

| Komponen | File | Varian / props | Catatan |
|---|---|---|---|
| Button | `button.blade.php` | `primary`, `secondary` (outline), `danger`, `ghost`; `size` sm/md; `loading` | Saat loading: disabled + spinner, cegah submit ganda |
| Input / Select / Textarea | `input.blade.php` … | `label`, `error`, `hint` | Label selalu terlihat (bukan hanya placeholder); error di bawah field, merah + ikon |
| Price | `price.blade.php` | `amount` (int rupiah) | Format `Rp10.000`, `tabular-nums` |
| Rating stars | `rating-stars.blade.php` | `value`, `count`, `size`; mode `input` | Tampil: ★ 4.8 (126). Input: 5 tombol radio bergaya bintang, bisa keyboard (← →) |
| Status badge | `status-badge.blade.php` | `status` | Peta warna di §4 |
| Trip card | `trip-card.blade.php` | `trip` | Lihat wireframe §5.1 |
| Product card | `product-card.blade.php` | `product` | Foto 1:1, nama 2 baris, harga estimasi + fee, sisa kuota |
| Seller badge | `seller-badge.blade.php` | `seller` | Avatar, nama toko, ✓ terverifikasi, ★ rata-rata |
| Countdown | `countdown.blade.php` | `until` | Alpine.js; < 24 jam → warna `accent`; lewat → "Ditutup" |
| Order stepper | `order-stepper.blade.php` | `order` | Langkah horizontal (desktop) / vertikal (mobile) |
| Fulfillment picker | `fulfillment-picker.blade.php` | `trip` | Dua kartu radio: "Ambil di tempat" / "Dikirim" |
| Pickup code | `pickup-code.blade.php` | `code` | Angka besar `text-3xl tracking-widest`, tombol salin |
| Empty state | `empty-state.blade.php` | `icon`, `title`, `action` | Ada ajakan bertindak, mis. "Cari trip" |
| Modal konfirmasi | `confirm-modal.blade.php` | `title`, `danger` | Untuk aksi tidak bisa dibatalkan (batal order, ban user) |
| Toast | `toast.blade.php` | success/error/info | `aria-live="polite"`, hilang 4 detik |
| Upload | `file-upload.blade.php` | `accept`, `max` | Preview gambar, info ukuran maks |
| Chat bubble | `chat-bubble.blade.php` | `mine`, `message` | Kanan (saya, `teal-700` teks putih) / kiri (lawan, `stone-100`) |
| Integration notice | `integration-notice.blade.php` | `driver` | Muncul di admin & checkout jika driver API dipilih tapi key kosong |

---

## 4. Peta warna status

### Order
| Status | Label UI | Warna | Siapa bertindak berikutnya |
|---|---|---|---|
| `pending_payment` | Menunggu Pembayaran | warning | Pembeli |
| `waiting_verification` | Menunggu Verifikasi | warning | Penjual |
| `paid` | Dibayar | success | Penjual |
| `purchased` | Barang Dibeli | info | Penjual |
| `price_adjustment` | Penyesuaian Harga | warning | Pembeli |
| `ready_for_pickup` | Siap Diambil | info | Pembeli |
| `shipped` | Dikirim | info | Kurir / Pembeli |
| `delivered` | Diterima | success | Pembeli (review) |
| `completed` | Selesai | success | — |
| `disputed` | Dalam Sengketa | danger | Admin |
| `refund_requested` | Proses Refund | warning | Penjual |
| `refunded` | Dikembalikan | stone (netral) | — |
| `cancelled` | Dibatalkan | stone (netral) | — |

### Trip
`draft` netral · `open` success "Buka" · `closed` stone "Ditutup" · `shopping` info "Sedang Belanja" · `delivering` info · `finished` success · `cancelled` danger · `hidden` danger (hanya admin & pemilik).

---

## 5. Wireframe halaman utama (mobile)

### 5.1 Beranda `/`
```text
┌─────────────────────────────┐
│ ☰  JastipKu        🔔3  💬1 │  ← header sticky
│ [🔍 Cari kota tujuan...   ] │
├─────────────────────────────┤
│ Kota populer:               │
│ (Bandung)(Jogja)(Bali)(Jkt) │  ← chip, scroll horizontal
├─────────────────────────────┤
│ Segera tutup                │
│ ┌─────────────────────────┐ │
│ │ [cover 16:9]            │ │
│ │ Medan → Bandung         │ │
│ │ 10–14 Jan · ⏱ 05:12:30  │ │  ← countdown amber
│ │ (●) Toko Rina ✓ ★4.8    │ │
│ │ 12 produk · sisa 8 slot │ │
│ └─────────────────────────┘ │
│ Trip terbaru  [Filter ⚙]    │
│ ...kartu trip...            │
├─────────────────────────────┤
│ 🏠 Beranda 🔍 Cari 🧾 Order 👤 Akun │ ← bottom nav (mobile)
└─────────────────────────────┘
```
Desktop: grid kartu 3 kolom, filter di sidebar kiri, bottom nav diganti menu header.

### 5.2 Detail trip `/trips/{trip}`
```text
┌─────────────────────────────┐
│ ← Detail Trip           ↗ ♡ │
│ [cover]                     │
│ Jastip Bandung — FO & Oleh2 │
│ 📍 Medan → Bandung          │
│ 🗓 10–14 Jan · Tiba ±17 Jan │
│ ⏱ Tutup dalam 05:12:30      │
│ 🚚 Dikirim  🏪 Ambil di tempat│
├─────────────────────────────┤
│ (●) Toko Rina ✓  ★4.8 (126) │
│ 32 trip selesai · balas ±5m │
│ [Follow] [💬 Chat]          │
├─────────────────────────────┤
│ Kebijakan fee & aturan ▾    │
├─────────────────────────────┤
│ Produk (12)                 │
│ ┌──────┐ ┌──────┐           │
│ │[img] │ │[img] │           │
│ │Kaos..│ │Brown.│           │
│ │Rp85rb│ │Rp45rb│           │
│ │+fee  │ │+fee  │           │
│ │[+ ]  │ │[+ ]  │           │
│ └──────┘ └──────┘           │
├─────────────────────────────┤
│ Ulasan ★4.8  [Lihat semua]  │
├─────────────────────────────┤
│ 🛒 3 item · Rp245.000 [Checkout]│ ← bar sticky bawah
└─────────────────────────────┘
```

### 5.3 Checkout `/checkout/{trip}`
```text
1. Cara menerima barang
   ┌──────────────┐ ┌──────────────┐
   │ (•) 🏪 Ambil │ │ ( ) 🚚 Kirim │
   │ di tempat    │ │ ke alamat    │
   │ Gratis       │ │ Ongkir nanti*│
   └──────────────┘ └──────────────┘
   → Ambil: pilih titik ambil (nama, alamat, jam buka)
   → Kirim: pilih alamat [Ubah] + kurir
   * mode manual: "Ongkir diinfokan penjual setelah barang ditimbang"
     mode API: daftar tarif kurir muncul di sini
2. Ringkasan item (qty bisa diubah)
3. Catatan untuk penjual
4. Rincian biaya
   Estimasi barang   Rp200.000
   Fee jastip         Rp30.000
   Ongkir                    -
   Total estimasi    Rp230.000
   ⓘ Harga final bisa menyesuaikan struk toko
[Buat Pesanan]
```

### 5.4 Detail order pembeli `/orders/{order}`
```text
JT-20261203-0001        [Menunggu Pembayaran]
Stepper: Bayar ● ─ Verifikasi ○ ─ Dibeli ○ ─ Dikirim/Siap ○ ─ Selesai ○
┌ Langkah berikutnya ───────────────┐
│ Transfer Rp230.000 ke             │
│ BCA 1234567890 a.n. Rina          │  [Salin]
│ Batas: 4 Des 14:00 (⏱ 23:10:05)   │
│ [Upload bukti transfer]           │
└───────────────────────────────────┘
Item · Pengiriman/Titik ambil · Riwayat status · [💬 Chat penjual] [Laporkan]
```
Varian kotak "Langkah berikutnya" per status:
- `price_adjustment`: tabel estimasi vs aktual per item + [Setujui & bayar selisih] [Tolak item].
- `ready_for_pickup`: **kode ambil besar** + alamat titik ambil + jam buka.
- `shipped`: kurir + resi [Salin] + tombol "Lacak" (manual: link situs kurir; API: timeline tracking) + [Pesanan diterima].
- `delivered`: form review bintang.

### 5.5 Form review bintang
```text
Bagaimana pesananmu?
   ☆ ☆ ☆ ☆ ☆          ← tap/klik, label "Sangat buruk … Sangat baik"
Detail (opsional)
   Kesesuaian barang   ☆☆☆☆☆
   Komunikasi          ☆☆☆☆☆
   Ketepatan waktu     ☆☆☆☆☆
   Pengemasan          ☆☆☆☆☆   (hanya jika dikirim)
Tag: (Barang original)(Fast response)(Packing rapi)(Sesuai estimasi)
[Tulis ulasan...]  ← wajib jika ≤ 2 bintang
[📷 Tambah foto (maks 3)]
[ ] Sembunyikan nama saya
[Kirim Ulasan]
```
Daftar ulasan di profil penjual: ringkasan (angka besar ★4.8 + bar distribusi 5→1), rata-rata per aspek, chip filter (Semua, 5★…1★, Dengan foto), kartu ulasan + balasan penjual (indent, latar `stone-50`).

### 5.6 Chat `/chat`
- Mobile: daftar percakapan → tap → layar percakapan penuh.
- Desktop (`lg`): 2 kolom — daftar (w-80) | percakapan.
```text
┌ Toko Rina ✓  · online        ⋮ ┐   ⋮ = Blokir, Laporkan
│ [Kartu order JT-...0001 · Dibayar] │
│        Kak, ukuran L ada? ▸ │
│ ◂ Ada kak, aku cek besok    │
│                     ✓✓ 10:21│
├─────────────────────────────┤
│ [📎] [Tulis pesan...   ] [➤]│
└─────────────────────────────┘
```
Label tipe percakapan: "Penjual", "Admin (Bantuan)", "Sengketa" (badge danger). Indikator "Mode tidak realtime" kecil bila fallback polling aktif.

### 5.7 Dashboard penjual `/seller`
- Kartu ringkasan: Perlu verifikasi bayar (n), Perlu dibeli (n), Siap diambil (n), Perlu dikirim (n), Rating ★.
- Tab order per status + pencarian kode order.
- Trip aktif dengan progres kuota (progress bar).
- Tombol utama: [+ Buat Trip].

### 5.8 Admin `/admin`
- Layout sidebar kiri (desktop) / drawer (mobile).
- Menu: Dashboard, Users, Verifikasi Penjual, Moderasi, Laporan, Dispute, Bantuan, Master Data, Integrasi, Pengaturan, Audit Log.
- Dashboard: kartu angka (user, penjual aktif, trip buka, laporan terbuka, dispute terbuka) + grafik order mingguan (komponen `<x-bar-chart>` — SVG/HTML buatan sendiri, tanpa library; ada tabel alternatif untuk pembaca layar).
- Tabel: pencarian, filter status, pagination, aksi di kolom kanan; aksi destruktif lewat modal konfirmasi berisi alasan wajib.
- Halaman **Integrasi**: dua kartu (Pembayaran, Pengiriman) → driver aktif, status "Key terisi ✓ / Belum dikonfigurasi", tabel 50 log webhook terakhir.

---

## 6. Pola interaksi & state

| Situasi | Perilaku |
|---|---|
| Loading daftar | Skeleton kartu (abu-abu berdenyut), bukan spinner penuh layar |
| Kosong | Empty state + aksi (mis. "Belum ada order — Cari trip") |
| Error server | Toast merah + pesan manusiawi; form tidak dikosongkan |
| Validasi form | Pesan per field dalam Bahasa Indonesia, fokus ke field error pertama |
| Aksi berhasil | Toast hijau; redirect ke halaman yang relevan |
| Notifikasi realtime | Badge lonceng bertambah + toast kecil; tidak memotong pekerjaan user |
| Trip lewat batas saat di keranjang | Banner merah "Trip sudah ditutup", tombol checkout nonaktif |
| Kuota habis | Tombol produk berubah "Kuota habis" (disabled) |

---

## 7. Aksesibilitas (WCAG 2.2 AA)
- Kontras teks ≥ 4.5:1 (token di §2.1 sudah memperhitungkan ini; jangan memakai teks putih di atas `amber-500`).
- Semua input punya `<label>`; error dihubungkan dengan `aria-describedby`.
- Fokus terlihat: `focus-visible:ring-2 ring-teal-700 ring-offset-2`.
- Rating bintang input = grup radio dengan label teks ("4 dari 5 bintang").
- Chat: daftar pesan `role="log"` + `aria-live="polite"`.
- Gambar produk punya `alt` (nama produk).
- Navigasi penuh dengan keyboard, modal menjebak fokus dan tertutup dengan Esc.
- Hormati `prefers-reduced-motion` (matikan animasi skeleton/countdown berkedip).

---

## 8. Konten & bahasa
- Bahasa Indonesia santai-sopan, sapaan "kamu".
- Rupiah: `Rp10.000` (tanpa spasi, titik ribuan). Tanggal: `10 Jan 2027`, waktu `14:00 WIB`.
- Tombol memakai kata kerja: "Buat Pesanan", "Upload Bukti", "Konfirmasi Diterima".
- Pesan error menjelaskan solusi: "Ukuran file maks 2 MB. Coba kompres fotonya." bukan "Upload gagal".

---

## 9. Struktur file view
```text
resources/views/
  components/          # komponen §3
  layouts/
    app.blade.php      # pembeli/publik (header + bottom nav)
    seller.blade.php   # dashboard penjual
    admin.blade.php    # sidebar admin
  pages/ atau livewire/
    home, trips/, orders/, checkout/, chat/, seller/, admin/
```
