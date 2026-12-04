<?php

namespace App\Notifications;

use App\Models\Message;
use Illuminate\Support\Str;

class NewMessageNotification extends AppNotification
{
    public function __construct(public Message $message) {}

    protected function payload(object $notifiable): array
    {
        return [
            'title' => 'Pesan baru dari '.$this->message->sender?->name,
            'body' => $this->message->body ? Str::limit($this->message->body, 80) : 'Mengirim gambar',
            'url' => route('chat.show', $this->message->conversation_id),
            'icon' => 'chat',
            'conversation_id' => $this->message->conversation_id,
        ];
    }
}
