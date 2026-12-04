<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi in-app (PRD §5.9): disimpan di tabel `notifications` dan disiarkan realtime
 * ke channel privat `App.Models.User.{id}`. Dikirim lewat queue agar request tetap cepat.
 *
 * Data standar: title, body, url, icon.
 */
abstract class AppNotification extends Notification implements ShouldQueue
{
    use Queueable;

    abstract protected function payload(object $notifiable): array;

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toArray(object $notifiable): array
    {
        return array_merge(['icon' => 'bell'], $this->payload($notifiable));
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
