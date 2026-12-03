<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum ShippingMethod: string
{
    use HasLabel;

    case Courier = 'courier';
    case Cod = 'cod';
    case Pickup = 'pickup';

    public function label(): string
    {
        return match ($this) {
            self::Courier => 'Kurir/ekspedisi',
            self::Cod => 'COD',
            self::Pickup => 'Ambil di tempat',
        };
    }
}
