<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum ReportReason: string
{
    use HasLabel;

    case Fraud = 'fraud';
    case Prohibited = 'prohibited';
    case Spam = 'spam';
    case Abusive = 'abusive';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Fraud => 'Penipuan',
            self::Prohibited => 'Barang terlarang',
            self::Spam => 'Spam',
            self::Abusive => 'Kasar/pelecehan',
            self::Other => 'Lainnya',
        };
    }
}
