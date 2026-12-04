<?php

namespace App\Notifications;

use App\Models\Trip;
use App\Support\Format;

class BookmarkClosingNotification extends AppNotification
{
    public function __construct(public Trip $trip) {}

    protected function payload(object $notifiable): array
    {
        return [
            'title' => 'Trip yang kamu simpan segera tutup',
            'body' => "{$this->trip->title} tutup ".Format::datetime($this->trip->close_order_at),
            'url' => route('trips.show', $this->trip),
            'icon' => 'clock',
        ];
    }
}
