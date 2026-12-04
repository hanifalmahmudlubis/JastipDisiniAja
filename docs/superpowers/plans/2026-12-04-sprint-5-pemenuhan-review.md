# Sprint 5 — Pembelian, Tagihan Tambahan, Kirim/Ambil, Refund, Scheduler & Review Bintang

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans. Steps use checkbox (`- [ ]`) syntax.

**Goal:** Order bisa berjalan dari `paid` sampai `completed`/`refunded`: penjual mengunggah struk + harga aktual (+ ongkir) → tagihan tambahan / refund selisih; pembeli setuju, tolak item, atau tolak semua; penjual mengirim (resi) atau menyiapkan ambil (kode 6 digit HMAC, hash, maks 5 percobaan); pembeli konfirmasi terima; refund dengan bukti & konfirmasi; scheduler otomatis; pembeli memberi review bintang (aspek, foto, tag, anonim) yang memperbarui rating penjual, penjual membalas sekali.

**Architecture:** `PurchaseService` (struk, harga aktual, delta, keputusan pembeli), `App\Contracts\ShippingProvider` + `ManualShippingProvider` (bind dari `config/shipping.php`), `FulfillmentService` (kirim, siap ambil, verifikasi kode, terima), `RefundService`, `ReviewService` (+ `ReviewPolicy`). Semua perubahan status via `OrderStatusService`.

**Spec:** desain §5.3–§5.6, §5.8, §5.12; PRD §5.7, §5.7a, §5.10, §5.13, §12 (AC pickup & review); DESIGN.md §5.4–§5.5 + revisi animasi.

## Global Constraints
- Constraint Sprint 1–4 berlaku. Struk/bukti refund di disk `local` (`receipts/{order}`, `refund-proofs/{order}`), disajikan via policy.
- Kode ambil: `code = 6 digit dari HMAC-SHA256(APP_KEY, "pickup:{order_id}:{nonce}")`; DB hanya `pickup_code_hash` (Hash::make) + `nonce`; salah 5× → `pickup_locked_at` + notifikasi admin.
- Delta = Σ(actual − estimated) × qty item aktif + ongkir (delivery). `grand_total` selalu dihitung ulang di service.
- Review: hanya pembeli, order `delivered`/`completed`, ≤ 30 hari sejak `delivered_at`, satu per order (unique), teks wajib bila ≤ 2★ (maks 1.000), foto ≤ 3, edit sekali dalam 7 hari; `rating_avg`/`rating_count` dihitung ulang (kecuali `is_hidden`).

## Review Focus
1. Kode pickup salah 5× → terkunci, percobaan ke-6 dengan kode benar tetap ditolak (Task 4).
2. Review kedua untuk order yang sama → ditolak; 2★ tanpa teks → ditolak (Task 6).
3. Pembeli menolak sebagian item → kuota item itu kembali, total & refund benar (Task 2).
4. Transisi via endpoint dari status salah (mis. kirim saat `paid`) → error, tidak ada riwayat (Task 3).
5. Penjual lain / pembeli lain mencoba aksi penjual/pembeli → 404 (semua task).

---
### Task 1: ShippingProvider contract + manual driver + struk & harga aktual
**Files:** `app/Contracts/ShippingProvider.php` (getRates, createShipment, track, handleWebhook), `app/Services/Shipping/{ManualShippingProvider,ShippingRate,TrackingEvent}.php`, `config/shipping.php`, binding; `app/Services/PurchaseService.php` (`recordPurchase(Order, User $seller, array $actualPrices /* item_id => int */, ?int $shippingCost, list<UploadedFile> $receipts): Order`).
Aturan: hanya dari `paid`; actual ≥ 0 integer; delivery wajib ongkir ≥ 0; simpan struk; hitung delta → `delta>0`: status `price_adjustment` + payment `adjustment` waiting; `delta<0`: tetap `purchased` + payment `refund` waiting (wajib diselesaikan sebelum kirim); `0`: `purchased`. Update `shipping_cost`, `adjustment_total`, `grand_total`.
- [ ] **Tests** `tests/Feature/Fulfillment/PurchaseTest.php`: lebih mahal → price_adjustment + adjustment amount benar; lebih murah → purchased + refund amount = |delta|; sama → purchased; delivery tanpa ongkir → error; status bukan paid → error; penjual lain → 404; struk privat.

### Task 2: Keputusan pembeli atas tagihan tambahan
**Files:** `PurchaseService::acceptAdjustment(Order, User $buyer, UploadedFile $proof)` (bukti untuk payment adjustment → penjual verifikasi), `verifyAdjustment(Order, User $seller)` → `purchased`, `rejectItems(Order, User $buyer, list<int> $itemIds)` (hanya item yang naik harga; item → rejected, kuota kembali, refund nilai item, hitung ulang delta; semua item ditolak → `refund_requested`), `rejectAll(Order, User $buyer)` → `refund_requested`.
- [ ] **Tests** `tests/Feature/Fulfillment/AdjustmentDecisionTest.php`.

### Task 3: Kirim (resi) & siap ambil + konfirmasi terima
**Files:** `app/Services/FulfillmentService.php` (`ship(Order, User, string $courier, string $trackingNo, ?UploadedFile $photo)`, `readyForPickup(Order, User, string $schedule)` → buat nonce + hash, `pickupCodeFor(Order): string` (hanya untuk pembeli), `verifyPickupCode(Order, User $seller, string $code)`, `confirmReceived(Order, User $buyer)`), syarat: refund selisih (bila ada) sudah `accepted` sebelum kirim/siap ambil.
- [ ] **Tests** `tests/Feature/Fulfillment/ShipAndPickupTest.php` (+ AC PRD §12 pickup).

### Task 4: Refund
**Files:** `app/Services/RefundService.php` (`uploadProof(Order, User $seller, UploadedFile, ?int $amount)`, `confirm(Order, User $buyer)` → `refunded`, `dispute(Order, User $buyer, string $reason)` → `disputed`), dispute pembukaan dasar (record `disputes` + chat dispute) — keputusan admin di Sprint 6.
- [ ] **Tests** `tests/Feature/Fulfillment/RefundTest.php`.

### Task 5: Scheduler lanjutan
**Files:** commands `jastip:auto-confirm-delivered` (shipped ≥ N hari → delivered), `jastip:auto-complete` (delivered ≥ komplain N hari tanpa dispute → completed), `jastip:auto-confirm-refunds` (bukti refund ≥ 3 hari → refunded), `jastip:pickup-reminders` (H+1/H+3), `jastip:finish-trips`; jadwal di `routes/console.php`.
- [ ] **Tests** `tests/Feature/Scheduler/FulfillmentSchedulerTest.php`.

### Task 6: Review bintang
**Files:** `app/Services/ReviewService.php` (`create`, `update` (sekali ≤ 7 hari), `reply` (penjual sekali), `toggleHelpful`, `recalculate(User $seller)`), `ReviewPolicy`, `ReviewRequest`, controller `ReviewController` (`/orders/{order}/review` create/store/edit/update), `Seller\ReviewController` (`/seller/reviews`, reply), komponen `rating-stars` mode input (radio bintang, keyboard ←→), bagian ulasan di profil penjual (distribusi 5→1 animasi bar, rata-rata aspek, filter), kartu "Langkah berikutnya" delivered → form review.
- [ ] **Tests** `tests/Feature/Reviews/ReviewTest.php` (+ AC PRD §12 review).
- [ ] UI penjual & pembeli untuk Task 1–4 di `seller/orders/show` & `orders/show` (kotak "Langkah berikutnya" per status, animasi).
- [ ] pint, build, suite hijau, pint --test bersih.
