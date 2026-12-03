<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum ReportStatus: string
{
    use HasLabel;

    case Open = 'open';
    case Reviewing = 'reviewing';
    case Resolved = 'resolved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Baru',
            self::Reviewing => 'Ditinjau',
            self::Resolved => 'Selesai',
            self::Rejected => 'Ditolak',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'warning',
            self::Reviewing => 'info',
            self::Resolved => 'success',
            self::Rejected => 'neutral',
        };
    }
}
