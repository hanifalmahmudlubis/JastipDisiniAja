<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum ConversationType: string
{
    use HasLabel;

    case BuyerSeller = 'buyer_seller';
    case Support = 'support';
    case Dispute = 'dispute';

    public function label(): string
    {
        return match ($this) {
            self::BuyerSeller => 'Penjual',
            self::Support => 'Admin (Bantuan)',
            self::Dispute => 'Sengketa',
        };
    }
}
