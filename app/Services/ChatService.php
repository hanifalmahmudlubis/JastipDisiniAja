<?php

namespace App\Services;

use App\Enums\ConversationStatus;
use App\Enums\ConversationType;
use App\Enums\UserRole;
use App\Events\MessageSent;
use App\Exceptions\DomainRuleException;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\NewMessageNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Chat 3 tipe (PRD §5.8): buyer_seller, support (user + admin), dispute (pembeli + penjual + admin).
 */
class ChatService
{
    /** Satu percakapan per pasangan pembeli–penjual (+ satu per order bila dari halaman order). */
    public function startBuyerSeller(User $buyer, User $seller, ?Order $order = null): Conversation
    {
        if ($buyer->id === $seller->id) {
            throw new DomainRuleException('Kamu tidak bisa chat dengan dirimu sendiri.');
        }

        return DB::transaction(function () use ($buyer, $seller, $order) {
            $existing = Conversation::query()
                ->where('type', ConversationType::BuyerSeller)
                ->when($order, fn ($q) => $q->where('order_id', $order->id), fn ($q) => $q->whereNull('order_id'))
                ->whereHas('participants', fn ($q) => $q->where('user_id', $buyer->id))
                ->whereHas('participants', fn ($q) => $q->where('user_id', $seller->id))
                ->lockForUpdate()
                ->first();

            return $existing ?? $this->create(ConversationType::BuyerSeller, [$buyer, $seller], $order);
        });
    }

    public function startSupport(User $user, string $subject): Conversation
    {
        $admins = User::query()->where('role', UserRole::Admin)->get()->all();

        return $this->create(ConversationType::Support, [$user, ...$admins], null, $subject);
    }

    public function startDispute(Order $order): Conversation
    {
        $existing = Conversation::query()->where('type', ConversationType::Dispute)->where('order_id', $order->id)->first();
        if ($existing) {
            return $existing;
        }

        $admins = User::query()->where('role', UserRole::Admin)->get()->all();

        return $this->create(ConversationType::Dispute, [$order->buyer, $order->seller, ...$admins], $order, "Sengketa {$order->code}");
    }

    /** @param list<User> $users */
    private function create(ConversationType $type, array $users, ?Order $order = null, ?string $subject = null): Conversation
    {
        $conversation = Conversation::query()->forceCreate([
            'type' => $type,
            'order_id' => $order?->id,
            'subject' => $subject,
            'status' => ConversationStatus::Open,
        ]);

        foreach (collect($users)->unique('id') as $user) {
            ConversationParticipant::query()->forceCreate(['conversation_id' => $conversation->id, 'user_id' => $user->id]);
        }

        return $conversation;
    }

    /**
     * Kirim pesan (teks/gambar/kartu referensi). Rate limit & blokir dicek di sini.
     */
    public function send(Conversation $conversation, User $sender, ?string $body, ?UploadedFile $image = null, ?string $refType = null, ?int $refId = null): Message
    {
        if (! $conversation->hasParticipant($sender)) {
            throw new DomainRuleException('Kamu bukan peserta percakapan ini.');
        }

        $body = trim((string) $body);
        if ($body === '' && ! $image && ! $refType) {
            throw new DomainRuleException('Tulis pesan atau lampirkan gambar.');
        }
        if (mb_strlen($body) > 2000) {
            throw new DomainRuleException('Pesan maksimal 2.000 karakter.');
        }

        if ($conversation->type === ConversationType::BuyerSeller && $this->isBlockedBetween($conversation, $sender)) {
            throw new DomainRuleException('Kamu tidak bisa mengirim pesan di percakapan ini karena salah satu pihak memblokir.');
        }

        $limit = Setting::int('chat_rate_per_minute', 30);
        $key = 'chat:'.$sender->id;
        if (RateLimiter::tooManyAttempts($key, $limit)) {
            throw new DomainRuleException('Kamu mengirim terlalu banyak pesan. Tunggu sebentar.');
        }
        RateLimiter::hit($key, 60);

        [$refType, $refId] = $this->validateRef($conversation, $sender, $refType, $refId);

        $message = DB::transaction(function () use ($conversation, $sender, $body, $image, $refType, $refId) {
            $message = new Message([
                'body' => $body !== '' ? $body : null,
                'attachment_path' => $image?->store("chat/{$conversation->id}", 'local'),
                'ref_type' => $refType,
                'ref_id' => $refId,
            ]);
            $message->conversation_id = $conversation->id;
            $message->sender_id = $sender->id;
            $message->save();

            $conversation->forceFill(['last_message_at' => now()])->save();
            // Percakapan bantuan yang sudah ditutup admin terbuka lagi bila ada pesan baru.
            if ($conversation->type === ConversationType::Support && $conversation->status === ConversationStatus::Closed) {
                $conversation->forceFill(['status' => ConversationStatus::Open])->save();
            }
            // Pengirim otomatis "sudah membaca" pesannya sendiri; percakapan muncul lagi bila disembunyikan.
            ConversationParticipant::query()->where('conversation_id', $conversation->id)
                ->update(['hidden_at' => null]);
            ConversationParticipant::query()->where('conversation_id', $conversation->id)->where('user_id', $sender->id)
                ->update(['last_read_message_id' => $message->id]);

            return $message;
        });

        broadcast(new MessageSent($message->load('sender:id,name')))->toOthers();
        $this->notifyRecipients($conversation, $message);

        return $message;
    }

    /**
     * Notifikasi pesan baru hanya untuk pesan belum-dibaca PERTAMA per percakapan,
     * supaya lonceng tidak dibanjiri tiap pesan (PRD §5.9).
     */
    private function notifyRecipients(Conversation $conversation, Message $message): void
    {
        $recipients = $conversation->participants()->where('user_id', '!=', $message->sender_id)->with('user')->get();

        foreach ($recipients as $participant) {
            // Penerima sedang membuka percakapan ini → tidak perlu notifikasi (PRD §5.9).
            if ($this->isViewing($conversation, $participant->user_id)) {
                continue;
            }

            $earlierUnread = $conversation->messages()
                ->where('id', '<', $message->id)
                ->where('sender_id', '!=', $participant->user_id)
                ->when($participant->last_read_message_id, fn ($q, $lastRead) => $q->where('id', '>', $lastRead))
                ->exists();

            if (! $earlierUnread && $participant->user) {
                $participant->user->notify(new NewMessageNotification($message));
            }
        }
    }

    public function markRead(Conversation $conversation, User $user): void
    {
        $lastId = $conversation->messages()->max('id');
        if ($lastId) {
            ConversationParticipant::query()->where('conversation_id', $conversation->id)->where('user_id', $user->id)
                ->update(['last_read_message_id' => $lastId]);
        }

        // Notifikasi pesan dari percakapan ini ikut dianggap terbaca (badge lonceng & chat sinkron).
        $user->unreadNotifications()
            ->where('type', NewMessageNotification::class)
            ->where('data->conversation_id', $conversation->id)
            ->update(['read_at' => now()]);
    }

    /** Tandai user sedang membuka percakapan (diperbarui tiap render/poll, kedaluwarsa 45 detik). */
    public function markViewing(Conversation $conversation, User $user): void
    {
        Cache::put($this->viewingKey($conversation->id, $user->id), true, now()->addSeconds(45));
    }

    private function isViewing(Conversation $conversation, int $userId): bool
    {
        return Cache::has($this->viewingKey($conversation->id, $userId));
    }

    private function viewingKey(int $conversationId, int $userId): string
    {
        return "chat:viewing:{$conversationId}:{$userId}";
    }

    public function unreadCount(User $user): int
    {
        return (int) Message::query()
            ->join('conversation_participants as cp', function ($join) use ($user) {
                $join->on('cp.conversation_id', '=', 'messages.conversation_id')->where('cp.user_id', '=', $user->id);
            })
            ->where('messages.sender_id', '!=', $user->id)
            ->where(fn ($q) => $q->whereNull('cp.last_read_message_id')->orWhereColumn('messages.id', '>', 'cp.last_read_message_id'))
            ->count();
    }

    public function hide(Conversation $conversation, User $user): void
    {
        ConversationParticipant::query()->where('conversation_id', $conversation->id)->where('user_id', $user->id)
            ->update(['hidden_at' => now()]);
    }

    public function block(User $blocker, User $blocked): void
    {
        if ($blocker->id === $blocked->id) {
            throw new DomainRuleException('Kamu tidak bisa memblokir dirimu sendiri.');
        }
        DB::table('blocks')->insertOrIgnore(['blocker_id' => $blocker->id, 'blocked_id' => $blocked->id, 'created_at' => now()]);
    }

    public function unblock(User $blocker, User $blocked): void
    {
        DB::table('blocks')->where('blocker_id', $blocker->id)->where('blocked_id', $blocked->id)->delete();
    }

    private function isBlockedBetween(Conversation $conversation, User $sender): bool
    {
        $otherIds = $conversation->participants()->where('user_id', '!=', $sender->id)->pluck('user_id');

        return DB::table('blocks')
            ->where(fn ($q) => $q->where('blocker_id', $sender->id)->whereIn('blocked_id', $otherIds))
            ->orWhere(fn ($q) => $q->whereIn('blocker_id', $otherIds)->where('blocked_id', $sender->id))
            ->exists();
    }

    /** Kartu order/produk hanya boleh merujuk objek yang relevan bagi peserta (cegah bocor data). */
    private function validateRef(Conversation $conversation, User $sender, ?string $refType, ?int $refId): array
    {
        if (! $refType) {
            return [null, null];
        }

        $valid = match ($refType) {
            'order' => ($order = Order::find($refId)) && $order->isPartOf($sender) && $conversation->hasParticipant($order->buyer) && $conversation->hasParticipant($order->seller),
            'product' => ($product = Product::with('trip')->find($refId)) && $conversation->hasParticipant($product->trip->seller),
            default => false,
        };

        if (! $valid) {
            throw new DomainRuleException('Lampiran kartu tidak valid untuk percakapan ini.');
        }

        return [$refType, $refId];
    }
}
