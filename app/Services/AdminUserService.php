<?php

namespace App\Services;

use App\Enums\TripStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Exceptions\DomainRuleException;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Manajemen user oleh admin (PRD §5.12). Semua aksi dicatat di audit log.
 * Admin tidak bisa mengubah akunnya sendiri (cegah terkunci di luar panel).
 */
class AdminUserService
{
    public function __construct(private AuditLogger $audit, private TripService $trips) {}

    public function suspend(User $target, User $admin, CarbonInterface $until, string $reason): void
    {
        $this->guard($target, $admin);
        $old = $target->only(['status', 'suspended_until', 'suspension_reason']);

        DB::transaction(function () use ($target, $until, $reason) {
            $target->forceFill(['status' => UserStatus::Suspended, 'suspended_until' => $until, 'suspension_reason' => $reason])->save();
            $this->endSessions($target);
        });

        $this->audit->log('user.suspended', $target, $old, ['status' => 'suspended', 'suspended_until' => $until->toIso8601String(), 'suspension_reason' => $reason], $admin);
    }

    public function ban(User $target, User $admin, string $reason): void
    {
        $this->guard($target, $admin);
        $old = $target->only(['status', 'suspension_reason']);

        DB::transaction(function () use ($target, $admin, $reason) {
            $target->forceFill(['status' => UserStatus::Banned, 'suspended_until' => null, 'suspension_reason' => $reason])->save();
            $this->endSessions($target);

            // Penjual diblokir → trip yang masih open disembunyikan dari katalog (desain §5.10).
            $target->trips()->where('status', TripStatus::Open)->get()
                ->each(fn ($trip) => $this->trips->hide($trip, $admin, 'Penjual diblokir: '.$reason));
        });

        $this->audit->log('user.banned', $target, $old, ['status' => 'banned', 'suspension_reason' => $reason], $admin);
    }

    public function activate(User $target, User $admin): void
    {
        $this->guard($target, $admin);
        $old = $target->only(['status', 'suspended_until', 'suspension_reason']);

        $target->forceFill(['status' => UserStatus::Active, 'suspended_until' => null, 'suspension_reason' => null])->save();

        $this->audit->log('user.activated', $target, $old, ['status' => 'active'], $admin);
    }

    public function forceLogout(User $target, User $admin): void
    {
        $this->guard($target, $admin);
        $this->endSessions($target);
        $this->audit->log('user.force_logout', $target, [], [], $admin);
    }

    /** Kirim tautan reset password ke email user (admin tidak pernah melihat/menentukan password). */
    public function sendPasswordReset(User $target, User $admin): string
    {
        $this->guard($target, $admin);
        $status = Password::broker()->sendResetLink(['email' => $target->email]);
        $this->audit->log('user.password_reset_sent', $target, [], ['status' => $status], $admin);

        return $status;
    }

    public function changeRole(User $target, User $admin, UserRole $role): void
    {
        $this->guard($target, $admin);
        if ($target->role === $role) {
            return;
        }
        if ($role === UserRole::Seller && $target->sellerProfile?->verification_status !== VerificationStatus::Approved) {
            throw new DomainRuleException('Role penjual hanya untuk user yang pengajuan penjualnya sudah disetujui.');
        }

        $old = ['role' => $target->role];
        DB::transaction(function () use ($target, $role) {
            $target->forceFill(['role' => $role])->save();
            // Hak akses berubah → sesi lama diakhiri supaya menu & izin dimuat ulang.
            $this->endSessions($target);
        });

        $this->audit->log('user.role_changed', $target, $old, ['role' => $role], $admin);
    }

    private function endSessions(User $target): void
    {
        $target->forceFill(['force_logout_at' => now(), 'remember_token' => Str::random(60)])->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $target->id)->delete();
        }
    }

    private function guard(User $target, User $admin): void
    {
        if ($target->is($admin)) {
            throw new DomainRuleException('Kamu tidak bisa mengubah akunmu sendiri dari panel admin.');
        }
    }
}
