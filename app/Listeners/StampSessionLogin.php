<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;

/**
 * Menyimpan waktu login di sesi, dipakai untuk "paksa logout" oleh admin (PRD §5.12):
 * sesi yang login sebelum users.force_logout_at tidak berlaku lagi.
 */
class StampSessionLogin
{
    public const SESSION_KEY = 'auth.logged_in_at';

    public function handle(Login $event): void
    {
        if (app()->bound('session.store') && request()->hasSession()) {
            request()->session()->put(self::SESSION_KEY, now()->getTimestamp());
        }
    }
}
