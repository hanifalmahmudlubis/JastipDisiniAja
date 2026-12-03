# Sprint 1 — Fondasi JastipKu Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Proyek Laravel 13 yang berjalan: login per role, seluruh skema database PRD §7 + tambahan desain, model/enum, seeder kota & kategori & setting, layout + komponen Blade dasar sesuai DESIGN.md.

**Architecture:** Breeze (Blade) untuk auth; Livewire 3.8 dipasang (dipakai mulai Sprint 3). Controller tipis → Form Request → Service → Model. Enum PHP backed di `app/Enums` memegang label & warna UI.

**Tech Stack:** PHP 8.4, Laravel 13, Breeze 2.4 (blade), Livewire 3.8, Tailwind, MariaDB 10.4 (XAMPP), PHPUnit.

**Spec:** `docs/superpowers/specs/2026-12-03-jastipku-design.md` (+ `PRD-Marketplace-Jastip.md` §7, `DESIGN.md` §2–§4, `CLAUDE.md`)

## Global Constraints

- Uang = integer rupiah (kolom `unsignedBigInteger`/`integer`), tidak pernah float/decimal (kecuali `rating_avg decimal(2,1)`).
- `APP_TIMEZONE=UTC`; tampilan `Asia/Jakarta` lewat `App\Support\Format::datetime()`.
- `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=en`; teks UI Bahasa Indonesia, sapaan "kamu".
- `role`, `status`, `verification_status` **tidak** ada di `$fillable` model mana pun.
- Warna hanya token DESIGN.md §2.1 (teal-700/800/50, amber-500/700, stone-*, green-700, red-700, sky-700).
- Font Plus Jakarta Sans; harga `tabular-nums`; target sentuh `h-11`.
- Tidak menambah package selain: `laravel/breeze` (dev), `livewire/livewire:^3.8`.
- Jangan commit tanpa izin pemilik; jangan `migrate:fresh` di DB dev tanpa izin (test DB terpisah boleh di-refresh).

## Review Focus

1. User `suspended` yang sudah login tetap memakai sesi lama → harus ter-logout di request berikutnya (test di Task 5).
2. Login brute force dari email berbeda per IP → limit per IP+email 5/menit, tercatat di `login_attempts` tanpa password (Task 5).
3. Register mengirim `role=admin` di payload → user tetap `buyer` (Task 5).
4. `Format::rupiah(0)` dan angka jutaan → `Rp0`, `Rp1.250.000` (Task 6).
5. Status enum tak dikenal di `<x-status-badge>` → tidak crash; tampil teks mentah netral (Task 6).

---

### Task 1: Scaffold Laravel 13 + Breeze Blade + Livewire 3

**Files:**
- Create: seluruh skeleton Laravel di root proyek (dokumen `.md` yang ada dipertahankan)
- Modify: `.env`, `.env.example`, `phpunit.xml`, `config/app.php` (timezone/locale via env)
- Create: `.git/info/exclude` berisi `graphify-out/`

- [ ] **Step 1:** `git init`; tambahkan `graphify-out/` ke `.git/info/exclude`.
- [ ] **Step 2:** `composer create-project laravel/laravel _scaffold "^13.0"` lalu pindahkan isinya ke root (jangan menimpa `*.md` milik pemilik; `README.md` skeleton dibuang).
- [ ] **Step 3:** `composer require laravel/breeze --dev`, `php artisan breeze:install blade --phpunit`, `composer require livewire/livewire:^3.8`, `npm install`, `npm run build`.
- [ ] **Step 4:** `.env`: `APP_NAME=JastipKu`, `APP_TIMEZONE=UTC`, `APP_LOCALE=id`, `DB_CONNECTION=mysql`, `DB_DATABASE=jastipku`, `DB_USERNAME=root`, `DB_PASSWORD=` (XAMPP default), `QUEUE_CONNECTION=database`, `FILESYSTEM_DISK=local`, plus blok `PAYMENT_DRIVER`/`SHIPPING_DRIVER` PRD §5.13 di `.env.example`. `phpunit.xml`: `DB_CONNECTION=mysql`, `DB_DATABASE=jastipku_testing`.
- [ ] **Step 5:** Start MariaDB XAMPP; `CREATE DATABASE jastipku` & `jastipku_testing` (utf8mb4_unicode_ci). `php artisan migrate`.
- [ ] **Step 6:** Run `php artisan test` → Expected: semua test bawaan Breeze PASS. Bila MariaDB 10.4 ditolak Laravel 13, berhenti dan laporkan ke pemilik.

### Task 2: Enum domain

**Files:**
- Create: `app/Enums/{UserRole,UserStatus,VerificationStatus,TripStatus,ProductStatus,OrderStatus,FulfillmentMethod,PaymentType,PaymentStatus,ConversationType,ConversationStatus,ReportStatus,DisputeStatus,DisputeDecision,ShippingMethod}.php`
- Create: `app/Enums/Concerns/HasLabel.php` (trait: `options(): array`)
- Test: `tests/Unit/Enums/OrderStatusTest.php`, `tests/Unit/Enums/TripStatusTest.php`

**Interfaces:**
- Produces: setiap enum `string`-backed dengan `label(): string` (teks UI DESIGN.md §4) dan, untuk enum status, `color(): string` ∈ {`neutral`,`success`,`warning`,`danger`,`info`}. `OrderStatus::isTerminal(): bool` (completed, refunded, cancelled). `OrderStatus::nextActor(): ?string` (`buyer`/`seller`/`admin`/null).

Nilai enum (verbatim PRD): OrderStatus = `pending_payment, waiting_verification, paid, purchased, price_adjustment, ready_for_pickup, shipped, delivered, completed, disputed, refund_requested, refunded, cancelled`. TripStatus = `draft, open, closed, shopping, delivering, finished, cancelled, hidden`. ProductStatus = `active, held, hidden`. ShippingMethod (metode trip) = `courier, cod, pickup`. FulfillmentMethod = `pickup, delivery`.

- [ ] **Step 1: Test** `OrderStatus::PendingPayment->label() === 'Menunggu Pembayaran'`, `->color() === 'warning'`; `OrderStatus::Refunded->color() === 'neutral'`; `OrderStatus::Disputed->color() === 'danger'`; `OrderStatus::Completed->isTerminal() === true`; `OrderStatus::Paid->isTerminal() === false`; `TripStatus::Open->label() === 'Buka'`, `TripStatus::Shopping->label() === 'Sedang Belanja'`.
- [ ] **Step 2:** Run `php artisan test --filter=Enums` → FAIL (class not found).
- [ ] **Step 3:** Implement semua enum di atas dengan label dari DESIGN.md §4.
- [ ] **Step 4:** Run → PASS.

### Task 3: Migrasi seluruh skema

**Files:**
- Create: `database/migrations/2026_12_03_0000xx_*.php` — satu migrasi per kelompok: `users` (modifikasi tabel Breeze), `cities_categories`, `seller_profiles`, `trips_products`, `pickup_points_addresses`, `carts`, `orders`, `payments_shipments`, `reviews`, `chat`, `social` (follows, city_subscriptions, bookmarks, blocks), `moderation` (reports, disputes, banned_words), `system` (settings, audit_logs, login_attempts, webhook_logs, order_sequences), `extras` (custom_requests, buyer_ratings), plus `php artisan make:notifications-table`, `make:queue-table` (sudah ada), `make:session-table` (sudah ada).
- Test: `tests/Feature/Schema/SchemaTest.php`

Kolom = PRD §7 **ditambah** kolom berikut (dari desain):

| Tabel | Kolom tambahan |
|---|---|
| `users` | `phone`, `role` (default `buyer`), `status` (default `active`), `suspended_until`, `suspension_reason`, `avatar_path`, `bio`, `city_id`, `anonymized_at`, 2FA kolom Fortify (`two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at`) |
| `seller_profiles` | `phone`, `city_id`, `avg_response_minutes` (nullable int), `dispute_rate` (decimal 5,4 default 0), `is_trusted` (bool), `submitted_at` |
| `cities` | `rajaongkir_city_id`, `biteship_area_id` (nullable) |
| `trips` | `status_before_hidden`, index `(status, destination_city_id, close_order_at)` |
| `products` | `is_custom` (bool), `custom_for_user_id` (nullable FK users) |
| `cart_items` | `user_id, trip_id, product_id, qty, variant, note`, unique `(user_id, product_id, variant)` |
| `orders` | `cancelled_at`, `status_changed_at`; index `(buyer_id,status)`, `(seller_id,status)` |
| `payments` | kolom integrasi PRD §5.13 + `buyer_confirmed_at`, `buyer_rejected_at`, `proof_uploaded_at` |
| `shipments` | kolom integrasi PRD §5.13 + `pickup_code_nonce`, `pickup_locked_at` |
| `addresses` | `rajaongkir_city_id`, `biteship_area_id` |
| `order_items` | `status` (`active`/`rejected`, default `active`) |
| `disputes` | `refund_amount` (nullable int) |
| `reviews` | `edit_count` (tinyint) |
| `order_sequences` | `date` (date, PK), `last_number` |
| `custom_requests` | `trip_id, buyer_id, name, description, reference_url, qty, status (pending/accepted/rejected), quoted_price, quoted_fee, product_id (nullable), rejection_reason` |
| `buyer_ratings` | `order_id` unique, `seller_id, buyer_id, rating_payment, rating_communication, note` |
| `conversations` | `subject` (nullable, untuk support) |
| `messages` | index `(conversation_id, id)`; `reported_at` tidak perlu (pakai `reports`) |

FK: `cascadeOnDelete` hanya untuk tabel anak murni (images, items, participants); data finansial/order **restrictOnDelete**. `trips` & `products` & `users` pakai `softDeletes`.

- [ ] **Step 1: Test** `SchemaTest::test_all_tables_exist` — assert `Schema::hasTable` untuk daftar 38 tabel di atas + PRD §7; `test_money_columns_are_integers` — `Schema::getColumnType('orders','grand_total')` ∈ {`bigint`,`int`,`integer`}; `test_order_indexes_exist` — `Schema::hasIndex('orders', ['buyer_id','status'])`.
- [ ] **Step 2:** Run `php artisan test --filter=SchemaTest` → FAIL.
- [ ] **Step 3:** Tulis migrasi.
- [ ] **Step 4:** Run → PASS; `php artisan migrate` di DB dev sukses.

### Task 4: Model, relasi, factory

**Files:**
- Create: `app/Models/*.php` untuk setiap tabel non-pivot; `database/factories/*Factory.php` untuk User, SellerProfile, City, Category, Trip, Product, PickupPoint, Address, Order, OrderItem, Payment, Shipment, Review, Conversation, Message.
- Test: `tests/Feature/Models/RelationsTest.php`, `tests/Feature/Models/MassAssignmentTest.php`

**Interfaces:**
- Produces: relasi persis tabel GRAPHIFY.md §5 (mis. `User::sellerProfile()`, `User::trips()` (FK `seller_id`), `User::orders()` (FK `buyer_id`), `Trip::seller()`, `Trip::originCity()`, `Trip::destinationCity()`, `Trip::products()`, `Trip::pickupPoints()`, `Order::buyer()`, `Order::seller()`, `Order::items()`, `Order::payments()`, `Order::histories()`, `Order::shipment()`, `Order::review()`, `Order::dispute()`, `Conversation::participants()`, `Conversation::messages()`, `Report::reportable()` morph). Cast enum di setiap kolom status/role. `User::isAdmin()`, `isSeller()` (role seller **dan** profile approved), `isActive()`. Factory states: `UserFactory::seller()` (membuat profile approved), `::admin()`, `::suspended()`; `TripFactory::open()`; `OrderFactory::status(OrderStatus)`.

- [ ] **Step 1: Test** relasi: trip factory dengan 2 product → `$trip->products()->count() === 2`; order → `$order->buyer->is($buyer)`; `User::factory()->seller()->create()->isSeller() === true`.
- [ ] **Step 2: Test** mass assignment: `User::create([... 'role' => 'admin'])` → `role === UserRole::Buyer`; `new SellerProfile(['verification_status' => 'approved'])` → atribut null.
- [ ] **Step 3:** Run → FAIL; implement; run → PASS.

### Task 5: Auth hardening (role, active, rate limit, admin command)

**Files:**
- Modify: `app/Http/Requests/Auth/LoginRequest.php` (rate limit key = `strtolower(email)|ip`, 5/menit), `app/Http/Controllers/Auth/RegisteredUserController.php` + view register (tambah `phone`, wajib, regex `^(\+62|62|0)8[0-9]{7,12}$`)
- Create: `app/Http/Middleware/EnsureRole.php` (alias `role`, contoh `role:admin`, `role:seller`), `app/Http/Middleware/EnsureUserIsActive.php` (global di grup `web` untuk user login), `app/Listeners/RecordLoginAttempt.php` (event `Login` & `Failed` → `login_attempts` dengan email, ip, user_agent, success — tanpa password), `app/Console/Commands/MakeAdmin.php` (`jastip:make-admin {email} {--name=}`; minta password via `secret()`; buat user role admin)
- Modify: `bootstrap/app.php` (daftar alias middleware)
- Test: `tests/Feature/Auth/RoleAccessTest.php`, `tests/Feature/Auth/ActiveUserTest.php`, `tests/Feature/Auth/LoginAttemptTest.php`, `tests/Feature/Auth/RegisterRoleTest.php`, `tests/Feature/Console/MakeAdminTest.php`

**Interfaces:**
- Produces: middleware alias `role:{buyer|seller|admin}`; route placeholder `GET /seller` (name `seller.dashboard`, middleware `auth, role:seller`) dan `GET /admin` (name `admin.dashboard`, `auth, role:admin`) yang merender layout kosong.
- `role:seller` lolos hanya bila `User::isSeller()`; admin tidak otomatis lolos `role:seller`.

- [ ] **Step 1: Tests**
  - `buyer GET /admin → 403`; `buyer GET /seller → 403`; `seller GET /seller → 200`; `admin GET /admin → 200`; guest `GET /admin` → redirect `/login`.
  - `suspended user GET /dashboard → redirect /login` dengan session error berisi alasan & tanggal; setelah `suspended_until` lewat → `ExpireSuspensions` belum ada, cukup test middleware menganggap `suspended_until < now` sebagai aktif.
  - Login gagal 6× (email sama, IP sama) → percobaan ke-6 mendapat error throttle; `login_attempts` berisi 5 baris `success=false` dan tidak ada kolom berisi password.
  - Register dengan `role=admin` → user baru `role=buyer`; tanpa `phone` → error validasi `phone`.
  - `artisan jastip:make-admin admin@x.test --name=Admin` (password via `expectsQuestion`) → user `role=admin`.
- [ ] **Step 2:** Run → FAIL; implement; run → PASS.

### Task 6: Fondasi UI — token, format, komponen, layout, seeder

**Files:**
- Modify: `tailwind.config.js` (fontFamily `sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans]`), `resources/css/app.css`, `resources/views/layouts/app.blade.php` (header sticky + bottom nav mobile per DESIGN.md §5.1), `resources/views/layouts/guest.blade.php`
- Create: `resources/views/layouts/seller.blade.php`, `resources/views/layouts/admin.blade.php` (sidebar desktop / drawer mobile, menu DESIGN.md §5.8)
- Create: `app/Support/Format.php` (`rupiah(int $amount): string` → `Rp10.000`; `date(Carbon|string|null): string` → `10 Jan 2027`; `datetime(...)`: `10 Jan 2027 14:00 WIB` dalam Asia/Jakarta), helper Blade directive `@rupiah`
- Create components `resources/views/components/`: `button` (variant primary/secondary/danger/ghost, size sm/md, `loading`), `input`, `select`, `textarea` (label, error dengan `aria-describedby`, hint), `price`, `status-badge` (prop `status` = enum instance atau string), `empty-state`, `toast` (Alpine, `aria-live="polite"`, 4 detik, membaca `session('status')`/`session('error')`), `confirm-modal` (Alpine, focus trap, Esc), `icon` (SVG Heroicons outline inline; set awal: home, magnifying-glass, receipt, user, bell, chat, bars-3, x-mark, check-badge, star, clock, map-pin, truck, building-storefront, plus, arrow-left, share, heart, exclamation-triangle, chevron-down)
- Create: `lang/id/*.php` (auth, validation, passwords, pagination — terjemahan Indonesia), `lang/id.json`
- Create: `database/seeders/{CitySeeder,CategorySeeder,SettingSeeder,DatabaseSeeder}.php`, `database/data/provinces.csv`, `database/data/regencies.csv` (dataset publik kode wilayah Kemendagri, tingkat provinsi + kab/kota), `app/Models/Setting.php` dengan `Setting::get(string $key, mixed $default = null)` (cache) & `Setting::put`
- Test: `tests/Unit/Support/FormatTest.php`, `tests/Feature/Components/ComponentsTest.php`, `tests/Feature/Seeders/SeederTest.php`

Nilai default setting (desain §5.6): `payment_due_hours=24`, `auto_confirm_shipped_days=7`, `complaint_window_days=2`, `pickup_deadline_days=7`, `refund_auto_confirm_days=3`, `seller_unresponsive_days=3`, `review_window_days=30`, `review_edit_days=7`, `upload_max_kb=2048`, `seller_registration_enabled=1`, `email_verification_enabled=0`, `mail_notifications=0`, `maintenance_mode=0`, `chat_rate_per_minute=30`.

Kategori awal: Fashion, Makanan & Oleh-oleh, Kosmetik & Skincare, Elektronik, Buku & Alat Tulis, Mainan & Hobi, Rumah Tangga, Lainnya; terlarang (`is_restricted=true`): Obat Keras, Senjata, Satwa Dilindungi.

- [ ] **Step 1: Tests**
  - `Format::rupiah(10000) === 'Rp10.000'`, `rupiah(0) === 'Rp0'`, `rupiah(1250000) === 'Rp1.250.000'`; `Format::datetime('2027-01-10 07:00:00' UTC) === '10 Jan 2027 14:00 WIB'`.
  - `Blade::render('<x-price :amount="85000"/>')` mengandung `Rp85.000` dan `tabular-nums`; `<x-status-badge :status="\App\Enums\OrderStatus::Paid"/>` mengandung `Dibayar`; `<x-status-badge status="aneh"/>` tidak exception dan mengandung `aneh`; `<x-input name="email" label="Email" error="Wajib"/>` mengandung `<label` dan `aria-describedby`.
  - Seeder: setelah `db:seed`, `City::count() >= 500`, `Province` distinct ≥ 34, `Category::where('is_restricted', true)->count() === 3`, `Setting::get('payment_due_hours') == 24`.
  - Halaman `/` (sementara welcome → layout app) 200 dan mengandung `JastipKu`; `/seller` untuk seller memakai layout seller (mengandung "Dashboard Penjual").
- [ ] **Step 2:** Run → FAIL; implement; run → PASS.
- [ ] **Step 3:** `npm run build`; `./vendor/bin/pint`; `php artisan test` → semua PASS; `./vendor/bin/pint --test` → bersih.
