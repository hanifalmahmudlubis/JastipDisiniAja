<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Admin tidak bisa register publik (PRD §3) — dibuat lewat command ini.
 */
class MakeAdmin extends Command
{
    protected $signature = 'jastip:make-admin {email} {--name=Admin JastipKu}';

    protected $description = 'Buat akun admin JastipKu (password diminta secara tersembunyi)';

    public function handle(): int
    {
        $email = strtolower((string) $this->argument('email'));
        $password = (string) $this->secret('Password admin (min 12 karakter)');

        $validator = Validator::make(
            ['email' => $email, 'password' => $password],
            ['email' => ['required', 'email', 'unique:users,email'], 'password' => ['required', 'min:12']],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name' => (string) $this->option('name'),
            'email' => $email,
            'password' => $password,
        ]);
        $user->forceFill(['role' => UserRole::Admin, 'email_verified_at' => now()])->save();

        $this->info("Admin {$email} dibuat. Aktifkan 2FA saat login pertama.");

        return self::SUCCESS;
    }
}
