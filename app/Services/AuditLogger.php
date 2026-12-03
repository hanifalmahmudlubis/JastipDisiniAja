<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Audit log aksi admin & perubahan penting (PRD §5.12).
 * Data pribadi (no. HP, alamat, rekening, dokumen) tidak pernah dicatat.
 */
class AuditLogger
{
    private const SENSITIVE_KEYS = [
        'phone', 'address', 'full_address', 'address_snapshot', 'bank_account_no', 'bank_account_name',
        'id_document_path', 'selfie_path', 'password', 'two_factor_secret', 'two_factor_recovery_codes',
        'pickup_code_hash', 'pickup_code_nonce', 'proof_path',
    ];

    public function log(string $action, ?Model $target = null, array $old = [], array $new = [], ?User $actor = null): AuditLog
    {
        $request = request();

        return AuditLog::create([
            'actor_id' => ($actor ?? $request->user())?->getKey(),
            'action' => $action,
            'target_type' => $target ? $target->getMorphClass() : null,
            'target_id' => $target?->getKey(),
            'old_values' => $this->clean($old) ?: null,
            'new_values' => $this->clean($new) ?: null,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);
    }

    private function clean(array $values): array
    {
        return array_map(
            fn ($v) => $v instanceof \BackedEnum ? $v->value : $v,
            Arr::except($values, self::SENSITIVE_KEYS),
        );
    }
}
