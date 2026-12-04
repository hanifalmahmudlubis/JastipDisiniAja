# Sprint 4 — Chat Realtime, Notifikasi, Follow & Langganan Kota Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Pembeli ↔ penjual (dan admin untuk bantuan/sengketa) bisa chat realtime dengan fallback polling; semua peristiwa penting memunculkan notifikasi in-app (lonceng + badge realtime); pembeli bisa follow penjual, berlangganan kota tujuan, dan bookmark trip — publikasi trip memberi tepat satu notifikasi per penerima.

**Architecture:** `ChatService` (buat/temukan percakapan, kirim pesan, tandai dibaca, blokir) + event `MessageSent` (ShouldBroadcast, queue) di channel privat `conversation.{id}` diotorisasi di `routes/channels.php` lewat `ConversationPolicy`. Notifikasi = Laravel Notification channel `database` + `broadcast` (channel `App.Models.User.{id}`). Livewire `ChatRoom` memakai Echo bila tersedia, `wire:poll.4s` bila tidak. Event domain (`TripPublished`, `OrderStatusChanged`) didengarkan listener yang mengirim notifikasi (queue).

**Tech Stack:** Laravel Reverb 1.x (`php artisan install:broadcasting`), `laravel-echo` + `pusher-js` (klien protokol, bukan layanan berbayar), Livewire 3, Alpine.

**Spec:** PRD §5.8, §5.9, §8 (channel), §12 (AC notifikasi & chat); desain §5.7 (dedupe notifikasi), §5.11; DESIGN.md §5.6 + revisi (animasi gelembung chat masuk).

## Global Constraints
- Constraint Sprint 1–3 berlaku. Isi chat dirender dengan `{{ }}` (tidak pernah `{!! !!}`).
- Broadcast & notifikasi lewat queue (`QUEUE_CONNECTION=database`); test memakai `Event::fake`/`Notification::fake` atau `BROADCAST_CONNECTION=null`.
- Rate limit kirim pesan: `Setting::int('chat_rate_per_minute', 30)` per user.
- Lampiran gambar chat: disk `local` `chat/{conversation_id}/`, `mimes:jpg,jpeg,png,webp`, max setting; disajikan lewat `PrivateFileController` + `ConversationPolicy`.
- Admin membaca percakapan `buyer_seller` hanya bila dilaporkan / terkait dispute, dan aksesnya dicatat `AuditLogger` (`chat.admin_viewed`).
- Tidak ada pesan yang dihapus permanen oleh user; "sembunyikan" = `conversation_participants.hidden_at`.

## Review Focus
1. User non-peserta subscribe `private-conversation.{id}` → ditolak (Task 2).
2. Pengguna yang diblokir mengirim pesan → ditolak; percakapan tetap terbaca riwayatnya (Task 3).
3. Follower yang juga pelanggan kota menerima **satu** notifikasi trip baru (Task 6).
4. Spam > batas/menit → pesan ditolak dengan pesan jelas (Task 3).
5. Membuka percakapan menandai dibaca & badge navbar berkurang (Task 4).

---

### Task 1: Pasang broadcasting (Reverb + Echo)
**Files:** `php artisan install:broadcasting --reverb` (non-interaktif), `config/broadcasting.php`, `config/reverb.php`, `resources/js/echo.js`, `.env.example` (`BROADCAST_CONNECTION=reverb`, `REVERB_*`, `VITE_REVERB_*`), `phpunit.xml` (`BROADCAST_CONNECTION=null`).
- [ ] Verifikasi: `php artisan test` tetap hijau; `npm run build` sukses; `php artisan reverb:start --debug` bisa dijalankan (cek manual singkat, lalu dihentikan).

### Task 2: Percakapan, peserta, otorisasi channel
**Files:** `app/Services/ChatService.php` (`startBuyerSeller(User $buyer, User $seller, ?Order $order = null): Conversation` — idempoten per pasangan + order; `startSupport(User $user, string $subject): Conversation` — peserta user + semua admin; `startDispute(Order $order): Conversation`), `app/Policies/ConversationPolicy.php` (`view`/`send`: peserta; admin untuk support & dispute; admin untuk buyer_seller hanya bila ada `reports` pada percakapan/pesannya), `routes/channels.php` (`conversation.{conversation}`, `App.Models.User.{id}`).
- [ ] **Tests** `tests/Feature/Chat/ConversationAccessTest.php`: startBuyerSeller dua kali → 1 percakapan; peserta lolos `/broadcasting/auth` untuk `private-conversation.{id}`, non-peserta 403; admin tidak bisa membuka buyer_seller tanpa laporan; support berisi admin; `App.Models.User.{id}` hanya user itu.

### Task 3: Kirim pesan, lampiran, blokir, rate limit
**Files:** `ChatService::send(Conversation, User $sender, ?string $body, ?UploadedFile $image, ?string $refType, ?int $refId): Message` (validasi: body atau gambar wajib, body ≤ 2000, ref harus order/produk yang relevan bagi peserta), event `app/Events/MessageSent.php` (`ShouldBroadcast`, `broadcastOn = PrivateChannel("conversation.{id}")`, payload aman: id, body, sender_id, sender_name, attachment_url, ref, created_at ISO), `ChatService::block(User, User)`/`unblock`, `app/Models/Block.php`.
- [ ] **Tests** `tests/Feature/Chat/SendMessageTest.php`: pesan tersimpan & `MessageSent` di-broadcast ke channel benar; non-peserta → 403; diblokir lawan → ditolak; > batas per menit → ditolak; gambar tersimpan privat & hanya peserta bisa unduh; body berisi `<script>` tampil ter-escape.

### Task 4: UI chat (Livewire) + baca + badge
**Files:** `app/Http/Controllers/ChatController.php` (`index` `/chat`, `show` `/chat/{conversation}`, `start` POST dari trip/produk/order, `support` POST "Hubungi Admin"), `app/Livewire/ChatRoom.php` (muat 30 pesan terakhir, "muat lebih lama", kirim, `markRead`, listener Echo `echo-private:conversation.{id},MessageSent`, fallback `wire:poll.4s` bila `$realtime=false`), komponen `chat-bubble`, views `chat/{index,show}` (2 kolom di `lg`, animasi gelembung masuk slide-in), badge jumlah belum dibaca di header (`ChatService::unreadCount(User)`), tombol "Chat penjual" di detail trip & order.
- [ ] **Tests** `tests/Feature/Chat/ChatUiTest.php`: `/chat` hanya percakapan sendiri; membuka percakapan menandai `last_read_message_id`; unreadCount berkurang; tombol chat penjual membuat/menemukan percakapan lalu redirect; `/chat/{id}` non-peserta 404.

### Task 5: Notifikasi in-app
**Files:** `app/Notifications/{TripPublishedNotification,OrderStatusChangedNotification,PaymentRejectedNotification,SellerApplicationReviewedNotification,NewMessageNotification}.php` (via `database`+`broadcast`, `ShouldQueue`, data: `title`, `body`, `url`, `icon`), listener `app/Listeners/SendOrderStatusNotifications.php` pada event baru `app/Events/OrderStatusChanged.php` (di-dispatch `OrderStatusService` setelah commit), `NotificationController` (`index` `/notifications`, `read`, `readAll`), Livewire `NotificationBell` (badge realtime + dropdown 5 terbaru + toast saat masuk), `SellerApplicationService` approve/reject kirim notifikasi.
- [ ] **Tests** `tests/Feature/Notifications/NotificationTest.php`: perubahan status order → pembeli/penjual yang relevan diberi notifikasi (bukan pelaku); bukti ditolak → pembeli; approve penjual → pemohon; `/notifications` hanya milik sendiri; tandai dibaca.

### Task 6: Follow, langganan kota, bookmark + notifikasi trip baru
**Files:** `app/Http/Controllers/FollowController.php`, `CitySubscriptionController.php`, `BookmarkController.php` (toggle POST, halaman `/me/following`, `/me/cities`, `/me/bookmarks`), event `TripPublished` di-dispatch `TripService::publish`, listener `NotifyTripAudience` (union follower penjual ∪ pelanggan kota tujuan, unik per user, kecuali penjual sendiri; kirim `TripPublishedNotification` sekali), command `jastip:bookmark-reminders` (trip dibookmark tutup < 24 jam, sekali per user — `closing_reminded_at`) dijadwalkan per jam.
- [ ] **Tests** `tests/Feature/Social/FollowAndSubscribeTest.php`: follow/unfollow idempoten; tidak bisa follow diri sendiri; publish → follower+pelanggan kota menerima tepat 1 notifikasi, penjual 0; bookmark reminder dikirim sekali.
- [ ] `./vendor/bin/pint`, `npm run build`, `php artisan test` hijau, `pint --test` bersih.
