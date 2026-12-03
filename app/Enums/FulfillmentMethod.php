<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum FulfillmentMethod: string
{
    use HasLabel;

    case Pickup = 'pickup';
    case Delivery = 'delivery';

    public function label(): string
    {
        return match ($this) {
            self::Pickup => 'Ambil di tempat',
            self::Delivery => 'Dikirim',
        };
    }
}
