<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum ConversationStatus: string
{
    use HasLabel;

    case Open = 'open';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Terbuka',
            self::Closed => 'Ditutup',
        };
    }
}
