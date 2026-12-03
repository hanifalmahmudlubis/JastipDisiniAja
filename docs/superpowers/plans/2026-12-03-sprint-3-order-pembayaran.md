# Sprint 3 — Keranjang, Checkout, Order & Pembayaran Manual Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Pembeli bisa menyimpan alamat, mengisi keranjang per trip, checkout (ambil di tempat / dikirim) dengan kuota aman dari race, membayar lewat transfer manual + upload bukti, dan penjual memverifikasi — order sampai `paid`, semua transisi tercatat.

**Architecture:** `OrderStatusService` satu-satunya pengubah `orders.status` (tabel transisi + aktor + efek samping + riwayat). `CheckoutService` membuat order dalam `DB::transaction` + `lockForUpdate` pada trip & produk. Pembayaran lewat interface `App\Contracts\PaymentGateway` dengan `ManualPaymentGateway` aktif (dipilih dari `config/payment.php`). Bukti bayar di disk private, disajikan lewat `PrivateFileController` + `OrderPolicy`.

**Tech Stack:** Laravel 13, Livewire 3 (keranjang & fulfillment picker), Alpine.

**Spec:** desain §5.2 (kuota), §5.3 (transisi), §5.6 (scheduler `CancelUnpaidOrders`), §5.9 (keranjang, kode order); PRD §4, §5.5–§5.7a, §5.13; DESIGN.md §5.3–§5.4 + revisi warna/animasi.

## Global Constraints

- Semua constraint Sprint 1–2 berlaku. Teks UI Indonesia; animasi sesuai DESIGN.md §2.6.
- Uang integer rupiah. `grand_total = subtotal_estimated + fee_total + shipping_cost + adjustment_total` (dihitung di service, tidak pernah dari request).
- Hanya `OrderStatusService::transition()` yang menulis `orders.status`; setiap panggilan menulis `order_status_histories`.
- Kode lain hanya mengenal `App\Contracts\PaymentGateway` (bukan class driver).
- Bukti bayar: `mimes:jpg,jpeg,png,pdf`, `max` = setting `upload_max_kb`; disk `local` folder `payment-proofs/{order_id}/`.
- Rekening penjual hanya tampil di halaman order milik pembeli itu.

## Review Focus

1. Dua checkout bersamaan untuk kuota terakhir → hanya satu order, lainnya "kuota habis" (Task 4).
2. Pembeli A membuka `/orders/{id}` milik pembeli C atau bukti bayarnya → 404/403 (Task 5, 6).
3. Penjual mencoba transisi tidak sah (`pending_payment → shipped`) → ditolak, tidak ada riwayat baru (Task 2).
4. Trip ditutup / produk ditahan setelah masuk keranjang → checkout ditolak dengan pesan jelas, keranjang tidak hilang (Task 4).
5. Order `pending_payment` lewat `payment_due_at` → `cancelled` oleh sistem & kuota kembali (Task 7).

---

### Task 1: Buku alamat
**Files:** `app/Http/Controllers/AddressController.php` (index/create/store/edit/update/destroy/makeDefault), `app/Policies/AddressPolicy.php`, `app/Http/Requests/AddressRequest.php`, views `addresses/{index,form}`; route `/me/addresses`.
- [ ] **Tests** `tests/Feature/Buyer/AddressBookTest.php`: tambah alamat pertama otomatis default; set default lain → hanya satu default; alamat user lain → 403; no. HP invalid → error; hapus alamat default → alamat lain jadi default.

### Task 2: `OrderStatusService` (state machine)
**Files:** `app/Services/OrderStatusService.php` — `transition(Order $order, OrderStatus $to, ?User $actor, ?string $note = null): Order`; `canTransition(Order, OrderStatus, ?User): bool`; `allowedTransitions(Order, ?User): list<OrderStatus>`. Tabel transisi = PRD §4 + desain §5.3 (termasuk `disputed → refund_requested`, bukan `→ refunded`). Aktor: `buyer` (pembeli order), `seller` (penjual order), `admin`, `system` (null). Efek samping: set `status_changed_at`, `cancelled_at`/`delivered_at`/`completed_at`; lepas kuota saat → `cancelled`/`refunded` (`products.sold_count -= qty` item aktif); `app/Exceptions/InvalidOrderTransition.php` (extends DomainRuleException).
- [ ] **Tests** `tests/Unit/Orders/OrderStatusServiceTest.php` (feature DB): transisi sah menulis 1 history (from, to, actor, note); `pending_payment → shipped` melempar & 0 history baru; pembeli tidak boleh `waiting_verification → paid`; sistem boleh `pending_payment → cancelled`; cancel melepas `sold_count`; transisi dari status terminal ditolak.

### Task 3: Keranjang (Livewire)
**Files:** `app/Services/CartService.php` (`add(User, Product, int $qty, ?string $variant, ?string $note)`, `update(CartItem, int $qty)`, `remove(CartItem)`, `groupedByTrip(User): Collection`, `issues(User, Trip): list<string>`), `app/Livewire/AddToCart.php` (tombol "Titip" di kartu produk), `app/Livewire/CartPage.php` (`/cart`), views; header badge jumlah item.
Aturan: tidak bisa menambah produk dari trip sendiri; varian harus salah satu opsi produk bila produk punya varian; qty ≥ 1 dan ≤ sisa kuota; tamu → redirect login.
- [ ] **Tests** `tests/Feature/Buyer/CartTest.php`: tambah 2× produk sama (varian sama) → qty dijumlah; produk trip sendiri → ditolak; varian tak dikenal → error; qty > sisa kuota → error; keranjang dikelompokkan per trip; item dari trip yang sudah tutup ditandai masalah.

### Task 4: Checkout (`CheckoutService`) + Payment contract
**Files:** `app/Contracts/PaymentGateway.php`, `app/Services/Payment/{ManualPaymentGateway,PaymentResult}.php`, `config/payment.php`, binding di `AppServiceProvider`; `app/Services/CheckoutService.php` (`checkout(User $buyer, Trip $trip, FulfillmentMethod $method, ?PickupPoint $point, ?Address $address, ?string $note): Order`), `app/Services/OrderCodeGenerator.php` (`next(): string` → `JT-YYYYMMDD-NNNN`, tabel `order_sequences` + `lockForUpdate`), `app/Http/Controllers/CheckoutController.php` (`show(Trip)`, `store(Trip)`), `app/Livewire/FulfillmentPicker.php`, view `checkout/show` (DESIGN §5.3, animasi).
Alur di dalam transaksi: lock trip → cek `isOpenForOrders()` → lock tiap produk → cek status active & sisa kuota & kuota trip (order & berat) → buat order + items (snapshot nama/harga/fee/berat) + `sold_count += qty` → `payment_due_at = now + setting` → history `null → pending_payment` → hapus item keranjang trip itu → `PaymentGateway::createPayment($order)`.
- [ ] **Tests** `tests/Feature/Buyer/CheckoutTest.php`: checkout pickup sukses (total benar, kode format, history awal, keranjang trip kosong); delivery menyalin `address_snapshot`; alamat milik orang lain → 403; titik ambil bukan milik trip → error; produk sisa 1 + dua pembeli berurutan → order kedua "kuota habis" & `sold_count` = quota; trip ditutup → error & keranjang tetap; penjual checkout trip sendiri → 403; `tests/Feature/Integrations/PaymentDriverTest.php`: container me-resolve `ManualPaymentGateway` bila `payment.driver=manual`.

### Task 5: Halaman order pembeli + upload bukti
**Files:** `app/Policies/OrderPolicy.php` (`view`: pembeli/penjual/admin; `uploadProof`: pembeli & status `pending_payment`), `app/Http/Controllers/OrderController.php` (`index` dengan tab status, `show`), `app/Http/Controllers/PaymentProofController.php` (`store(Order)`), `PrivateFileController::paymentProof(Payment)`, component `order-stepper` (horizontal desktop / vertikal mobile, animasi isi), views `orders/{index,show}` (DESIGN §5.4 "Langkah berikutnya", rekening + tombol salin + countdown batas bayar).
- [ ] **Tests** `tests/Feature/Buyer/OrderPagesTest.php`: daftar hanya order sendiri; order orang lain → 404; upload bukti → payment `waiting` + order `waiting_verification` + history; upload saat status lain → 403; file > batas → error; bukti hanya bisa dibuka pembeli/penjual order & admin.

### Task 6: Penjual — order masuk & verifikasi pembayaran
**Files:** `app/Http/Controllers/Seller/OrderController.php` (`index` filter status + cari kode, `show`, `acceptPayment`, `rejectPayment` (alasan wajib → payment rejected + order `pending_payment` + `payment_due_at` diperpanjang 24 jam), `refundBeforeShopping` (`paid → refund_requested`)), views `seller/orders/{index,show}`; dashboard penjual menampilkan kartu ringkasan (perlu verifikasi bayar, perlu dibeli) + trip aktif dengan progress kuota.
- [ ] **Tests** `tests/Feature/Seller/OrderVerificationTest.php`: terima → `paid` & payment accepted & verified_by; tolak tanpa alasan → error; tolak → `pending_payment` + alasan tampil ke pembeli; penjual lain → 403; transisi tidak sah via endpoint → flash error.

### Task 7: Pembatalan otomatis & pembatalan oleh pembeli
**Files:** `app/Console/Commands/CancelUnpaidOrders.php` (`jastip:cancel-unpaid`), jadwal tiap 5 menit di `routes/console.php`; `OrderController::cancel` (pembeli, hanya `pending_payment`); `TripService::cancel` kini memanggil `OrderStatusService` (pending → cancelled, waiting_verification/paid → refund_requested) — hapus catatan "Sprint 3" di service; `app/Console/Commands/CloseExpiredTrips.php` (`jastip:close-expired-trips`, tiap menit).
- [ ] **Tests** `tests/Feature/Scheduler/CancelUnpaidOrdersTest.php`: order lewat batas → cancelled (actor null) & kuota kembali; belum lewat → tetap; `tests/Feature/Scheduler/CloseExpiredTripsTest.php`; `tests/Feature/Buyer/CancelOrderTest.php`; pembatalan trip membatalkan/merefund order sesuai status.
- [ ] `./vendor/bin/pint`, `npm run build`, `php artisan test` hijau, `pint --test` bersih.
