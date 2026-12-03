# Sprint 2 — Penjual, Trip & Katalog Publik Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** User bisa mengajukan diri jadi penjual dan diverifikasi admin; penjual membuat trip + produk (dengan foto) mengikuti lifecycle trip desain §5.7; publik menelusuri trip di beranda/cari/detail/profil penjual.

**Architecture:** Controller tipis → Form Request → Service (`app/Services/*`) → Model. Otorisasi lewat `TripPolicy`, `ProductPolicy`, `SellerProfilePolicy`. File identitas di disk `local` (private) disajikan oleh `PrivateFileController` setelah cek policy. Foto publik di disk `public` setelah dikompres `ImageService`.

**Tech Stack:** Laravel 13, Blade, Alpine (bundel Livewire), GD.

**Spec:** `docs/superpowers/specs/2026-12-03-jastipku-design.md` (§5.7, §5.10, §6) + PRD §5.2–§5.4, §8 + DESIGN.md §3, §5.1–§5.2

## Global Constraints

- Semua global constraint Sprint 1 berlaku (uang integer, enum, fillable, token warna, teks Indonesia).
- Upload: `mimes:jpg,jpeg,png,webp` (+`pdf` hanya untuk dokumen identitas), `max` = `Setting::int('upload_max_kb', 2048)`; nama file acak (`Str::uuid()`), tidak pernah nama asli.
- Dokumen identitas & selfie: disk `local`, folder `private/seller-applications/{user_id}/`; tidak pernah di `public`.
- Setiap aksi admin (approve/reject penjual, hide/unhide trip) → `AuditLogger::log()`.
- Trip publik = status ∈ {open, closed, shopping, delivering, finished}; `draft`/`hidden`/`cancelled` hanya terlihat pemilik (& admin).
- Produk publik = status `active` dan bukan `is_custom` (kecuali untuk `custom_for_user_id`).

## Review Focus

1. Penjual A mengedit/menghapus trip atau produk milik penjual B lewat ganti ID → 403 (Task 3, 4).
2. Pengunjung membuka `/trips/{id}` trip `draft`/`hidden` → 404 (Task 6).
3. URL dokumen identitas dibuka user lain → 403; file tidak ada di `storage/app/public` (Task 1).
4. Upload file `.php` yang di-rename `.jpg` atau > batas ukuran → ditolak validasi (Task 1, 4).
5. Trip yang sudah punya order dihapus → ditolak; edit kota/tanggal setelah ada order → field terkunci (Task 3).

---

### Task 1: Pengajuan penjual + file privat + AuditLogger

**Files:**
- Create: `app/Services/AuditLogger.php` (`log(string $action, ?Model $target = null, array $old = [], array $new = [], ?User $actor = null): AuditLog` — isi ip & user_agent dari request; jangan pernah memasukkan no. HP/alamat/rekening ke `new_values`)
- Create: `app/Services/SellerApplicationService.php` (`submit(User $user, array $data, UploadedFile $selfie, ?UploadedFile $idDocument): SellerProfile`, `approve(SellerProfile $p, User $admin): void`, `reject(SellerProfile $p, User $admin, string $reason): void`)
- Create: `app/Http/Requests/SellerApplicationRequest.php`, `app/Http/Controllers/SellerApplicationController.php` (`create`, `store`), `app/Http/Controllers/PrivateFileController.php` (`sellerDocument(SellerProfile $profile, string $type)`; `$type ∈ {selfie, id_document}`)
- Create: `app/Policies/SellerProfilePolicy.php` (`viewDocuments`: admin atau pemilik)
- Create: `app/Http/Controllers/Admin/SellerApplicationController.php` (`index` antrean pending, `show`, `approve`, `reject`) + views `admin/seller-applications/{index,show}`
- Create: views `seller/apply.blade.php`, component `file-upload.blade.php` (accept, max, preview gambar Alpine, info ukuran maks)
- Test: `tests/Feature/Seller/SellerApplicationTest.php`, `tests/Feature/Admin/SellerVerificationTest.php`

Aturan: submit hanya bila `seller_registration_enabled`; user yang sudah approved → redirect ke `/seller`; pending → tampil status; rejected → boleh ajukan ulang (record di-update, status kembali pending, `rejection_reason` null). Approve → `users.role = seller`, `verified_at`, `verified_by`; notifikasi in-app menyusul di Sprint 4 (sekarang flash saja).

- [ ] **Tests:** submit valid → profile pending, file ada di `Storage::disk('local')` path `private/seller-applications/{id}/…`, `Storage::disk('public')` kosong; tanpa selfie → error `selfie`; file `.txt` → error; registrasi dimatikan → 403; admin approve → role seller & `isSeller()` true & 1 baris `audit_logs` action `seller.approved`; reject tanpa alasan → error `reason`; reject → pemohon bisa submit ulang; buyer lain GET dokumen → 403; admin GET dokumen → 200; buyer GET `/admin/seller-applications` → 403.
- [ ] Run → FAIL; implement; run → PASS.

### Task 2: ImageService + moderasi konten

**Files:**
- Create: `app/Services/ImageService.php` (`storePublic(UploadedFile $file, string $dir, int $maxSide = 1600): string` — decode GD, resize sisi terpanjang ≤ `$maxSide`, encode WebP q80 (fallback JPEG bila `imagewebp` tidak ada), simpan ke disk `public`, return path; `delete(?string $path): void`)
- Create: `app/Services/ContentModeration.php` (`check(string ...$texts): ?string` → kata terlarang pertama yang cocok (case-insensitive, batas kata) atau null; `holdReasonFor(Product $p): ?string` → alasan bila kategori `is_restricted` atau ada kata terlarang di nama/deskripsi)
- Test: `tests/Feature/Services/ImageServiceTest.php`, `tests/Feature/Services/ContentModerationTest.php`

- [ ] **Tests:** gambar 3000×2000 → tersimpan, `getimagesize` sisi terpanjang 1600; gambar 800×600 tidak diperbesar; `check('Jual pistol air')` dengan banned word `pistol` → `'pistol'`; `check('Kapistolan')` → null (batas kata); produk berkategori restricted → alasan berisi nama kategori.
- [ ] Run → FAIL; implement; run → PASS.

### Task 3: Trip CRUD + lifecycle (penjual)

**Files:**
- Create: `app/Services/TripService.php` — `create(User $seller, array $data, array $pickupPointIds, ?UploadedFile $cover): Trip`, `update(Trip $trip, array $data, ...): Trip` (bila trip punya order: hanya `description`, `fee_policy`, `cover_path`, perpanjangan `close_order_at` yang diterapkan; field lain diabaikan + pesan), `publish(Trip $trip): void`, `close(Trip $trip): void`, `reopen(Trip $trip, Carbon $newCloseAt): void`, `markShopping(Trip)`, `markDelivering(Trip)`, `cancel(Trip $trip, string $reason): void` (Sprint 2: tanpa order → status cancelled; aturan order masuk Sprint 3), `delete(Trip $trip): void` (tolak bila ada order), `hide(Trip, User $admin)`, `unhide(Trip, User $admin)`
- Create: `app/Exceptions/DomainRuleException.php` (pesan Indonesia untuk user; dirender sebagai redirect back + flash `error`)
- Create: `app/Policies/TripPolicy.php` (`view`: publik bila status publik, selain itu pemilik/admin; `update`/`delete`/`changeStatus`: pemilik dan `isSeller()`; `moderate`: admin)
- Create: `app/Http/Requests/Seller/TripRequest.php` (aturan PRD §5.3: kota ada, `return_date >= depart_date`, `close_order_at <= depart_date 23:59` dan `> now`, `estimated_arrival_date >= return_date`, `shipping_methods` array min 1 ⊂ ShippingMethod, pickup → `pickup_point_ids` min 1 milik penjual, quota ≥ 1 bila diisi, cover image)
- Create: `app/Http/Controllers/Seller/TripController.php` (resource + `publish`, `close`, `reopen`, `status`), views `seller/trips/{index,create,edit,_form,show}`
- Create: `app/Http/Controllers/Seller/PickupPointController.php` (CRUD sederhana, dibutuhkan untuk metode pickup) + `PickupPointPolicy`, views `seller/pickup-points/*`. **Hapus titik ambil yang sudah dipakai order/trip → hanya `is_active=false`** (temuan review Sprint 1: FK order `nullOnDelete` akan menghilangkan lokasi order berjalan).
- Modify: `app/Http/Middleware/EnsureRole.php` → `UserRole::tryFrom`, role tak dikenal = 403 (temuan minor Sprint 1, sekalian karena middleware dipakai banyak route baru).
- Test: `tests/Feature/Seller/TripManagementTest.php`, `tests/Feature/Seller/TripLifecycleTest.php`, `tests/Feature/Seller/PickupPointTest.php`

- [ ] **Tests:** buat trip valid → draft; `return_date < depart_date` → error; publish tanpa produk aktif → error flash & tetap draft; publish dengan produk → open + `published_at`; metode pickup tanpa titik ambil → error; penjual B update trip A → 403; hapus trip tanpa order → soft delete; hapus trip dengan order → error & masih ada; trip ber-order: update `destination_city_id` diabaikan, `description` berubah; close → closed; reopen dengan `close_order_at` masa depan → open; cancel tanpa alasan → error; titik ambil penjual lain tidak bisa dipasang (validasi).
- [ ] Run → FAIL; implement; run → PASS.

### Task 4: Produk dalam trip (penjual)

**Files:**
- Create: `app/Services/ProductService.php` (`create(Trip $trip, array $data, array $images): Product` — status `held` + `held_reason` bila `ContentModeration::holdReasonFor` ≠ null, else `active`; `update(...)`; `delete(Product $p)` — bila pernah dipesan → status hidden, else soft delete; maks 5 foto)
- Create: `app/Policies/ProductPolicy.php` (via trip pemilik), `app/Http/Requests/Seller/ProductRequest.php` (harga & fee integer ≥ 0, `estimated_price` ≥ 1000, quota ≥ 1, weight_gram ≥ 0, images.* image max, maks 5), `app/Http/Controllers/Seller/ProductController.php` (nested `trips.products`), views `seller/products/{create,edit,_form}`
- Test: `tests/Feature/Seller/ProductManagementTest.php`

- [ ] **Tests:** tambah produk → active + 2 foto di disk public; kategori restricted → held + alasan; banned word di nama → held; 6 foto → error; produk trip penjual lain → 403; hapus produk yang ada di `order_items` → status hidden bukan terhapus; harga "12.5" → error integer.
- [ ] Run → FAIL; implement; run → PASS.

### Task 5: Komponen katalog

**Files:**
- Create components: `trip-card` (boarding-pass: rute kota asal → tujuan sebagai elemen terbesar, tanggal, countdown, seller-badge, jumlah produk, sisa slot), `product-card` (foto 1:1, nama 2 baris, harga estimasi + fee, sisa kuota / "Kuota habis"), `seller-badge` (avatar inisial, nama toko, ✓ Terverifikasi, ★ rata-rata (jumlah)), `countdown` (Alpine; < 24 jam → amber; lewat → "Ditutup"; menghormati reduced-motion), `rating-stars` (mode tampil; mode input menyusul Sprint 5)
- Test: `tests/Feature/Components/CatalogComponentsTest.php`

- [ ] **Tests:** trip-card memuat nama kota asal & tujuan dan link `/trips/{id}`; product-card dengan sisa 0 memuat "Kuota habis"; seller-badge memuat "★ 4.8 (126)" dan teks "Terverifikasi"; countdown memuat atribut `datetime` ISO UTC.
- [ ] Run → FAIL; implement; run → PASS.

### Task 6: Halaman publik + filter

**Files:**
- Create: `app/Http/Controllers/HomeController.php` (`__invoke`: "Segera tutup" 6 trip open urut `close_order_at`, "Trip terbaru" 9, chip kota populer = 8 kota tujuan dengan trip open terbanyak), `app/Http/Controllers/TripController.php` (`index` filter `city`, `date` (tanggal di antara depart–return), `category`, `q` (judul trip / nama produk), `sort` ∈ {closing, newest, rating}; paginate 12; eager load `seller.sellerProfile`, `originCity`, `destinationCity`, `withCount products`), `show(Trip $trip)` (policy view; produk publik), `product(Trip $trip, Product $product)` (produk harus milik trip & publik), `app/Http/Controllers/SellerProfileController.php` (`show(User $user)` — 404 bila bukan penjual; trip publik miliknya)
- Create views: `home`, `trips/index` (filter sidebar desktop, sheet mobile), `trips/show` (wireframe DESIGN §5.2; tombol keranjang nonaktif "Segera" sampai Sprint 3), `trips/product`, `sellers/show`
- Test: `tests/Feature/Public/BrowseTripsTest.php`

- [ ] **Tests:** beranda menampilkan trip open dan tidak menampilkan draft/hidden; filter `city` hanya trip ke kota itu; `q=brownies` menemukan trip yang punya produk "Brownies"; `sort=closing` urut naik `close_order_at`; trip draft → 404 untuk publik, 200 untuk pemilik; produk held tidak tampil di detail trip; `/sellers/{buyer}` → 404; query count halaman `/trips` dengan 12 trip ≤ 10 (cegah N+1).
- [ ] Run → FAIL; implement; run → PASS.
- [ ] `npm run build`, `./vendor/bin/pint`, `php artisan test` hijau, `pint --test` bersih.
