<?php

namespace App\Support;

use App\Enums\UserStatus;
use App\Models\User;

class AccountStatus
{
    /** Pesan untuk user yang tidak boleh masuk (PRD §5.1: alasan + tanggal berakhir). */
    public static function blockedMessage(User $user): string
    {
        $reason = $user->suspension_reason ?: 'tidak disebutkan';

        if ($user->status === UserStatus::Banned) {
            return "Akunmu diblokir permanen. Alasan: {$reason}.";
        }

        $until = $user->suspended_until
            ? ' sampai '.Format::datetime($user->suspended_until)
            : '';

        return "Akunmu ditangguhkan{$until}. Alasan: {$reason}.";
    }
}
