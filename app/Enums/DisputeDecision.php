<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum DisputeDecision: string
{
    use HasLabel;

    case Seller = 'seller';
    case Buyer = 'buyer';

    public function label(): string
    {
        return match ($this) {
            self::Seller => 'Untuk penjual',
            self::Buyer => 'Untuk pembeli',
        };
    }
}
