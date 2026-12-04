<?php

namespace App\Notifications;

use App\Models\CustomRequest;

class CustomRequestReceivedNotification extends AppNotification
{
    public function __construct(public CustomRequest $request) {}

    protected function payload(object $notifiable): array
    {
        return [
            'title' => 'Permintaan barang baru',
            'body' => "Pembeli minta \"{$this->request->name}\" × {$this->request->qty}. Beri harga atau tolak.",
            'url' => route('seller.custom-requests.index'),
            'icon' => 'shopping-bag',
        ];
    }
}
