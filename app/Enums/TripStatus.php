<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum TripStatus: string
{
    use HasLabel;

    case Draft = 'draft';
    case Open = 'open';
    case Closed = 'closed';
    case Shopping = 'shopping';
    case Delivering = 'delivering';
    case Finished = 'finished';
    case Cancelled = 'cancelled';
    case Hidden = 'hidden';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Open => 'Buka',
            self::Closed => 'Ditutup',
            self::Shopping => 'Sedang Belanja',
            self::Delivering => 'Sedang Dikirim',
            self::Finished => 'Selesai',
            self::Cancelled => 'Dibatalkan',
            self::Hidden => 'Disembunyikan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft, self::Closed => 'neutral',
            self::Open, self::Finished => 'success',
            self::Shopping, self::Delivering => 'info',
            self::Cancelled, self::Hidden => 'danger',
        };
    }

    /** Trip yang boleh tampil ke publik. */
    public function isPublic(): bool
    {
        return ! in_array($this, [self::Draft, self::Hidden], true);
    }
}
