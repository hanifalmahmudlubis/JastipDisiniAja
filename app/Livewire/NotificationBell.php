<?php

namespace App\Livewire;

use Livewire\Component;

/**
 * Lonceng notifikasi di header: badge belum dibaca + 5 terbaru, ikut bertambah realtime (PRD §5.9).
 */
class NotificationBell extends Component
{
    public int $unread = 0;

    public function mount(): void
    {
        $this->unread = auth()->user()->unreadNotifications()->count();
    }

    public function getListeners(): array
    {
        $id = auth()->id();

        return ["echo-private:App.Models.User.{$id},.Illuminate\\Notifications\\Events\\BroadcastNotificationCreated" => 'received'];
    }

    public function received(array $payload = []): void
    {
        $this->unread = auth()->user()->unreadNotifications()->count();
        if (! empty($payload['title'])) {
            $this->dispatch('toast', type: 'info', message: $payload['title']);
        }
    }

    public function render()
    {
        return view('livewire.notification-bell', [
            'latest' => auth()->user()->notifications()->limit(5)->get(),
        ]);
    }
}
