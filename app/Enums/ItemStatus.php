<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum ItemStatus: string
{
    use HasLabel;

    case Active = 'active';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Rejected => 'Ditolak pembeli',
        };
    }
}
