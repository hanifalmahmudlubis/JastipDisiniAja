<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum PaymentType: string
{
    use HasLabel;

    case Payment = 'payment';
    case Adjustment = 'adjustment';
    case Refund = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::Payment => 'Pembayaran',
            self::Adjustment => 'Tagihan tambahan',
            self::Refund => 'Refund',
        };
    }
}
