<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum ProductStatus: string
{
    use HasLabel;

    case Active = 'active';
    case Held = 'held';
    case Hidden = 'hidden';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Held => 'Ditahan (review)',
            self::Hidden => 'Disembunyikan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Held => 'warning',
            self::Hidden => 'danger',
        };
    }
}
