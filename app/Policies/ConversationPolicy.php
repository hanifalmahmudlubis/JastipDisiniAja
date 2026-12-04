<?php

namespace App\Policies;

use App\Enums\ConversationType;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Report;
use App\Models\User;

/**
 * Akses percakapan (PRD §5.8, §9): peserta saja. Admin melihat chat pribadi pembeli–penjual
 * HANYA bila percakapan/pesannya dilaporkan atau terkait dispute (dan aksesnya diaudit).
 */
class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        if ($conversation->hasParticipant($user)) {
            return true;
        }

        return $user->isAdmin() && $this->adminMayRead($conversation);
    }

    public function send(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user);
    }

    private function adminMayRead(Conversation $conversation): bool
    {
        if ($conversation->type !== ConversationType::BuyerSeller) {
            return true;
        }

        if ($conversation->order?->dispute()->exists()) {
            return true;
        }

        return Report::query()
            ->where(fn ($q) => $q->where('reportable_type', $conversation->getMorphClass())->where('reportable_id', $conversation->id))
            ->orWhere(fn ($q) => $q->where('reportable_type', (new Message)->getMorphClass())
                ->whereIn('reportable_id', $conversation->messages()->select('id')))
            ->exists();
    }
}
