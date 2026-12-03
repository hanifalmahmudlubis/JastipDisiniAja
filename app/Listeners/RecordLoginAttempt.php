<?php

namespace App\Listeners;

use App\Models\LoginAttempt;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Str;

/**
 * Mencatat setiap percobaan login (PRD §5.12). Tidak pernah menyimpan password.
 */
class RecordLoginAttempt
{
    public function handleLogin(Login $event): void
    {
        $this->record((string) $event->user->email, true);
    }

    public function handleFailed(Failed $event): void
    {
        $this->record((string) ($event->credentials['email'] ?? ''), false);
    }

    private function record(string $email, bool $success): void
    {
        $request = request();

        LoginAttempt::create([
            'email' => Str::limit(Str::lower($email), 250, ''),
            'ip' => $request->ip() ?? '0.0.0.0',
            'success' => $success,
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);
    }
}
