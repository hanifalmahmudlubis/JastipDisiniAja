<?php

namespace App\Notifications;

use App\Enums\CustomRequestStatus;
use App\Models\CustomRequest;

class CustomRequestAnsweredNotification extends AppNotification
{
    public function __construct(public CustomRequest $request) {}

    protected function payload(object $notifiable): array
    {
        $accepted = $this->request->status === CustomRequestStatus::Accepted;

        return [
            'title' => $accepted ? 'Permintaan barangmu diterima' : 'Permintaan barangmu ditolak',
            'body' => $accepted
                ? "\"{$this->request->name}\" sudah masuk keranjang. Cek harga lalu checkout sebelum trip ditutup."
                : "\"{$this->request->name}\": ".($this->request->rejection_reason ?? 'penjual tidak bisa membelikan.'),
            'url' => $accepted ? route('cart') : route('custom-requests.index'),
            'icon' => 'shopping-bag',
        ];
    }
}
