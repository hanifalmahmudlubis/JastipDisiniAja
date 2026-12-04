<?php

namespace App\Notifications;

use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Notifikasi in-app (PRD §5.9): disimpan di tabel `notifications` dan disiarkan realtime
 * ke channel privat `App.Models.User.{id}`. Dikirim lewat queue agar request tetap cepat.
 * Bila admin mengaktifkan `mail_notifications`, salinannya juga dikirim ke email (desain §6).
 *
 * Data standar: title, body, url, icon.
 */
abstract class AppNotification extends Notification implements ShouldQueue
{
    use Queueable;

    abstract protected function payload(object $notifiable): array;

    public function via(object $notifiable): array
    {
        $channels = ['database', 'broadcast'];

        if (Setting::bool('mail_notifications') && $this->hasMailbox($notifiable)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    /**
     * Notifikasi in-app ditulis langsung (sync) supaya tetap muncul walau `queue:work` belum jalan;
     * siaran realtime & email tetap lewat queue agar request tidak lambat.
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    public function toArray(object $notifiable): array
    {
        return array_merge(['icon' => 'bell'], $this->payload($notifiable));
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);

        $mail = (new MailMessage)
            ->subject($data['title'].' — '.config('app.name'))
            ->greeting('Halo '.($notifiable->name ?? '').',')
            ->line($data['body'] ?? '');

        if (! empty($data['url'])) {
            $mail->action('Buka di '.config('app.name'), $data['url']);
        }

        return $mail->salutation('Salam, tim '.config('app.name'));
    }

    /** Akun yang sudah dianonimkan tidak punya email asli. */
    private function hasMailbox(object $notifiable): bool
    {
        $email = (string) ($notifiable->email ?? '');

        return $email !== '' && ! Str::endsWith($email, '@deleted.invalid') && empty($notifiable->anonymized_at);
    }
}
