<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum CustomRequestStatus: string
{
    use HasLabel;

    case Pending = 'pending';
    case Accepted = 'accepted';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu penjual',
            self::Accepted => 'Diterima',
            self::Rejected => 'Ditolak',
        };
    }
}
