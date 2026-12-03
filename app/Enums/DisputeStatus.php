<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum DisputeStatus: string
{
    use HasLabel;

    case Open = 'open';
    case Reviewing = 'reviewing';
    case Decided = 'decided';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Dibuka',
            self::Reviewing => 'Ditinjau admin',
            self::Decided => 'Diputuskan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'danger',
            self::Reviewing => 'warning',
            self::Decided => 'neutral',
        };
    }
}
