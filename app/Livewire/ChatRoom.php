<?php

namespace App\Livewire;

use App\Exceptions\DomainRuleException;
use App\Models\Conversation;
use App\Models\Setting;
use App\Services\ChatService;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Ruang chat realtime: Echo (Reverb) bila tersedia, fallback `wire:poll` bila websocket mati (PRD §5.8).
 */
class ChatRoom extends Component
{
    use WithFileUploads;

    #[Locked]
    public Conversation $conversation;

    public string $body = '';

    public $image = null;

    #[Locked]
    public int $limit = 30;

    /** Diaktifkan dari browser bila koneksi Echo gagal → polling 4 detik. */
    public bool $polling = false;

    public function mount(Conversation $conversation): void
    {
        abort_unless(auth()->user()?->can('view', $conversation), 403);
        $this->conversation = $conversation;
    }

    public function getListeners(): array
    {
        return ["echo-private:conversation.{$this->conversation->id},.MessageSent" => 'refreshMessages'];
    }

    #[On('chat-refresh')]
    public function refreshMessages(ChatService $chat): void
    {
        if ($this->conversation->hasParticipant(auth()->user())) {
            $chat->markRead($this->conversation, auth()->user());
        }
    }

    public function send(ChatService $chat): void
    {
        $user = auth()->user();
        abort_unless($user->can('send', $this->conversation), 403);

        $this->validate([
            'body' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.Setting::int('upload_max_kb', 2048)],
        ]);

        try {
            $chat->send($this->conversation, $user, $this->body, $this->image);
        } catch (DomainRuleException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());

            return;
        }

        $this->reset('body', 'image');
        $this->dispatch('chat-sent');
    }

    public function loadOlder(): void
    {
        $this->limit = min($this->limit + 30, 500);
    }

    public function enablePolling(): void
    {
        $this->polling = true;
    }

    public function render(ChatService $chat)
    {
        if ($this->conversation->hasParticipant(auth()->user())) {
            $chat->markViewing($this->conversation, auth()->user());
        }

        /** @var Collection $messages */
        $messages = $this->conversation->messages()
            ->with('sender:id,name')
            ->latest('id')
            ->limit($this->limit + 1)
            ->get();

        return view('livewire.chat-room', [
            'messages' => $messages->take($this->limit)->reverse()->values(),
            'hasOlder' => $messages->count() > $this->limit,
            'others' => $this->conversation->users()->where('users.id', '!=', auth()->id())->with('sellerProfile:id,user_id,shop_name')->get(),
        ]);
    }
}
