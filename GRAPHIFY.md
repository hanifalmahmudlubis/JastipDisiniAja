# GRAPHIFY.md — Peta Pengetahuan Marketplace Jastip

> Dokumen ini ditulis untuk diproses `/graphify` (dan dibaca manusia). Isinya entitas, modul, dan relasi
> proyek dalam bentuk eksplisit `A —relasi→ B`, supaya graph yang terbentuk konsisten dengan
> `PRD-Marketplace-Jastip.md`, `DESIGN.md`, dan `CLAUDE.md`.
> Nama node memakai nama yang sama persis dengan kode/tabel (mis. `Order`, `orders`, `PaymentGateway`).

---

## 1. Cara pakai

Jalankan dari root proyek:

```bash
/graphify .
```
Bangun graph pertama kali (dokumen + kode).

```bash
/graphify . --update
```
Setelah menambah/mengubah file — hanya file yang berubah yang diekstrak ulang.

```bash
/graphify query "alur order dari checkout sampai review"
```
Tanya graph (BFS, konteks luas).

```bash
/graphify path "Trip" "Review"
```
Jalur terpendek antar dua konsep.

```bash
/graphify explain "PaymentGateway"
```
Penjelasan satu node.

Kapan rebuild: setelah tiap sprint (PRD §10), setelah menambah migration/model/service baru, atau setelah PRD/DESIGN berubah.

Yang **tidak** perlu ikut diproses: `vendor/`, `node_modules/`, `storage/`, `public/build/`, `.env`, file upload user. (`.env` berisi rahasia — jangan pernah dimasukkan ke graph.)

---

## 2. Dokumen sumber

| Dokumen | Isi | Relasi |
|---|---|---|
| `PRD-Marketplace-Jastip.md` | Kebutuhan produk | —mendefinisikan→ semua modul §3 |
| `DESIGN.md` | Design system, komponen, wireframe | —mengatur tampilan→ semua halaman §6 |
| `CLAUDE.md` | Aturan kerja AI | —membatasi→ cara implementasi semua modul |
| `GRAPHIFY.md` | Peta ini | —merangkum→ PRD, DESIGN, CLAUDE |

---

## 3. Aktor (role)

- `Buyer` (Pembeli) —adalah→ `User` dengan `role=buyer`
- `Seller` (Penjual/Jastiper) —adalah→ `User` dengan `role=seller` + `SellerProfile.verification_status=approved`
- `Admin` —adalah→ `User` dengan `role=admin` + 2FA wajib
- `Buyer` —mengajukan→ `SellerProfile` —diverifikasi oleh→ `Admin`
- `Seller` —membuat→ `Trip`
- `Seller` —mengelola→ `Product`, `PickupPoint`
- `Buyer` —membuat→ `Order`
- `Buyer` —menulis→ `Review`
- `Seller` —membalas→ `Review`
- `Buyer`/`Seller` —mengirim→ `Message` dalam `Conversation`
- `Buyer`/`Seller` —membuat→ `Report`, `Dispute`
- `Admin` —memutuskan→ `Dispute`, —memproses→ `Report`, —memoderasi→ `Trip`/`Product`/`Review`, —men-suspend→ `User`

---

## 4. Domain inti & relasinya

### 4.1 Trip & produk
- `Trip` —dimiliki→ `Seller` (`trips.seller_id`)
- `Trip` —berangkat dari→ `City` (`origin_city_id`)
- `Trip` —menuju→ `City` (`destination_city_id`)
- `Trip` —berisi→ `Product` (1..n)
- `Trip` —menawarkan→ `PickupPoint` (n..n via `trip_pickup_points`)
- `Trip` —memicu notifikasi→ `TripPublishedNotification` —diterima→ `Follow` & `CitySubscription`
- `Trip` —punya status→ `TripStatus` (draft, open, closed, shopping, delivering, finished, cancelled, hidden)
- `CloseExpiredTripsJob` (scheduler) —mengubah→ `Trip` open→closed
- `Product` —termasuk→ `Category`; `Product` —punya→ `ProductImage`
- `BannedWord` / `Category.is_restricted` —menahan→ `Product` (status held)

### 4.2 Order
- `Order` —milik→ `Buyer`; —untuk→ `Trip`; —dilayani→ `Seller`
- `Order` —berisi→ `OrderItem` —merujuk→ `Product`
- `Order` —punya→ `OrderStatusHistory` (setiap transisi)
- `Order` —punya status→ `OrderStatus` (lihat PRD §4)
- `OrderStatusService` —satu-satunya yang mengubah→ `Order.status`
- `Order` —memilih→ `FulfillmentMethod` (pickup | delivery)
- `Order(pickup)` —diambil di→ `PickupPoint`; —diverifikasi dengan→ kode ambil 6 digit (`shipments.pickup_code_hash`)
- `Order(delivery)` —dikirim ke→ `Address` (disalin ke `address_snapshot`)
- `Order` —punya→ `Payment` (payment | adjustment | refund)
- `Order` —punya→ `Shipment`
- `Order` —bisa punya→ `Dispute`
- `Order` —menerima→ `Review` (maks 1)
- `CheckoutService` —mengunci kuota→ `Product` (transaksi + `lockForUpdate`)
- `AutoConfirmDeliveredJob` (scheduler) —mengubah→ `Order` shipped→delivered

### 4.3 Pembayaran & pengiriman (siap integrasi API)
- `CheckoutService` —memanggil→ `PaymentGateway` (interface)
- `PaymentGateway` —diimplementasikan→ `ManualPaymentGateway` (aktif), `MidtransPaymentGateway` (template), `XenditPaymentGateway` (template)
- `OrderService` —memanggil→ `ShippingProvider` (interface)
- `ShippingProvider` —diimplementasikan→ `ManualShippingProvider` (aktif), `RajaOngkirShippingProvider` (template), `BiteshipShippingProvider` (template)
- `config/payment.php` (`PAYMENT_DRIVER`) —memilih→ implementasi `PaymentGateway`
- `config/shipping.php` (`SHIPPING_DRIVER`) —memilih→ implementasi `ShippingProvider`
- `AppServiceProvider` —mengikat (bind)→ interface ke driver
- `PaymentWebhookController` —memverifikasi signature lalu memanggil→ `PaymentGateway::handleWebhook` —memperbarui→ `Payment`, `Order`
- `ShippingWebhookController` —memanggil→ `ShippingProvider::handleWebhook` —memperbarui→ `Shipment`, `Order`
- Kedua webhook —mencatat ke→ `WebhookLog`
- Driver template —melempar→ `IntegrationNotConfiguredException` bila key kosong

### 4.4 Review bintang
- `Review` —untuk→ `Order` (unique) —tentang→ `Seller` —ditulis→ `Buyer`
- `Review` —punya→ `ReviewPhoto` (maks 3), `ReviewHelpful`
- `Review` —memperbarui→ `SellerProfile.rating_avg`, `rating_count`
- `ReviewPolicy` —mengizinkan→ review hanya bila `Order` delivered/completed dan belum ada review
- `Review` (rating ≤ 2) —wajib→ teks ulasan

### 4.5 Chat realtime
- `Conversation` —bertipe→ buyer_seller | support | dispute
- `Conversation` —punya peserta→ `ConversationParticipant` —adalah→ `User`
- `Conversation` —berisi→ `Message`
- `Conversation(dispute)` —terkait→ `Dispute` & `Order`
- `MessageSent` (event) —disiarkan lewat→ `Reverb` ke channel `private-conversation.{id}`
- `routes/channels.php` + `ConversationPolicy` —mengotorisasi→ channel
- `Laravel Echo` (browser) —berlangganan→ channel; fallback polling Livewire
- `Block` —mencegah→ `Message` antar dua user

### 4.6 Notifikasi
- `Notification` (tabel bawaan Laravel) —disiarkan lewat→ `Reverb` ke `private-App.Models.User.{id}`
- Pemicu: `Trip` publish, perubahan `OrderStatus`, `Payment` diterima/ditolak, `Message` baru, hasil verifikasi `SellerProfile`, `Report`, `Dispute`

### 4.7 Admin & keamanan
- `Admin` —melihat→ `AuditLog`, `LoginAttempt`, `WebhookLog`
- Setiap aksi admin —ditulis ke→ `AuditLog`
- `RateLimiter` —membatasi→ login, kirim `Message`, upload, webhook
- `Setting` —mengatur→ batas waktu bayar, auto-terima, komplain, pickup, ukuran upload
- Policy: `OrderPolicy`, `TripPolicy`, `ProductPolicy`, `ConversationPolicy`, `ReviewPolicy` —mencegah→ IDOR

---

## 5. Tabel database → model

| Tabel | Model | Relasi utama |
|---|---|---|
| `users` | `User` | hasOne `SellerProfile`; hasMany `Trip`, `Order`, `Address` |
| `seller_profiles` | `SellerProfile` | belongsTo `User` |
| `cities` | `City` | hasMany `Trip` (destination) |
| `categories` | `Category` | hasMany `Product` |
| `trips` | `Trip` | belongsTo `User`(seller), `City`×2; hasMany `Product`, `Order`; belongsToMany `PickupPoint` |
| `products` | `Product` | belongsTo `Trip`, `Category`; hasMany `ProductImage`, `OrderItem` |
| `pickup_points` | `PickupPoint` | belongsTo `User`(seller), `City` |
| `addresses` | `Address` | belongsTo `User`, `City` |
| `orders` | `Order` | belongsTo `User`(buyer), `User`(seller), `Trip`, `PickupPoint`; hasMany `OrderItem`, `Payment`, `OrderStatusHistory`; hasOne `Shipment`, `Review`, `Dispute` |
| `order_items` | `OrderItem` | belongsTo `Order`, `Product` |
| `order_status_histories` | `OrderStatusHistory` | belongsTo `Order`, `User`(actor) |
| `payments` | `Payment` | belongsTo `Order` |
| `shipments` | `Shipment` | belongsTo `Order`, `PickupPoint` |
| `reviews` | `Review` | belongsTo `Order`, `User`(buyer), `User`(seller); hasMany `ReviewPhoto` |
| `conversations` | `Conversation` | hasMany `Message`, `ConversationParticipant`; belongsTo `Order` (nullable) |
| `messages` | `Message` | belongsTo `Conversation`, `User`(sender) |
| `follows`, `city_subscriptions`, `bookmarks`, `blocks` | pivot | — |
| `reports` | `Report` | morphTo `reportable` |
| `disputes` | `Dispute` | belongsTo `Order` |
| `webhook_logs` | `WebhookLog` | — |
| `audit_logs`, `login_attempts`, `settings`, `banned_words`, `notifications` | — | — |

---

## 6. Halaman → modul

| Halaman | Modul yang dipakai | Komponen DESIGN.md |
|---|---|---|
| Beranda `/` | Trip, City, Review (rata-rata) | trip-card, countdown, rating-stars |
| Detail trip | Trip, Product, SellerProfile, Review | product-card, seller-badge, countdown |
| Checkout | Order, PickupPoint, Address, PaymentGateway, ShippingProvider | fulfillment-picker, price |
| Detail order | Order, Payment, Shipment, Review | order-stepper, status-badge, pickup-code |
| Review | Review | rating-stars (input) |
| Chat | Conversation, Message, Reverb | chat-bubble |
| Dashboard penjual | Order, Trip, Review | status-badge |
| Admin | User, SellerProfile, Report, Dispute, AuditLog, WebhookLog, Setting | confirm-modal, integration-notice |

---

## 7. Pertanyaan yang cocok ditanyakan ke graph
- "Apa saja yang terdampak kalau saya mengubah `OrderStatus`?"
- "Jalur dari `Trip` ke `Review`?"
- "File mana yang harus disentuh saat mengaktifkan Midtrans?"
- "Policy mana yang melindungi data `Order`?"
- "Komponen UI apa yang dipakai halaman checkout?"
