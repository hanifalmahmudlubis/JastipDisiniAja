<?php

namespace App\Notifications;

use App\Models\Trip;
use App\Support\Palette;

class TripPublishedNotification extends AppNotification
{
    public function __construct(public Trip $trip) {}

    protected function payload(object $notifiable): array
    {
        $trip = $this->trip->loadMissing(['destinationCity', 'seller.sellerProfile']);
        $shop = $trip->seller->sellerProfile?->shop_name ?? $trip->seller->name;

        return [
            'title' => 'Trip baru ke '.Palette::shortCity($trip->destinationCity?->name),
            'body' => "{$shop}: {$trip->title}",
            'url' => route('trips.show', $trip),
            'icon' => 'map-pin',
        ];
    }
}
