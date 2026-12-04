<?php

namespace App\Notifications;

class SellerApplicationReviewedNotification extends AppNotification
{
    public function __construct(public bool $approved, public ?string $reason = null) {}

    protected function payload(object $notifiable): array
    {
        return $this->approved
            ? ['title' => 'Selamat, kamu jastiper terverifikasi!', 'body' => 'Sekarang kamu bisa membuat trip dan menerima titipan.', 'url' => route('seller.dashboard'), 'icon' => 'check-badge']
            : ['title' => 'Pengajuan penjual ditolak', 'body' => "Alasan: {$this->reason}. Perbaiki lalu ajukan ulang.", 'url' => route('seller.apply'), 'icon' => 'exclamation-triangle'];
    }
}
