<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LoginAttempt;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Audit log & log login (PRD §5.12), termasuk deteksi banyak login gagal.
 */
class LogController extends Controller
{
    public const SUSPICIOUS_FAILURES = 5;

    public function audit(Request $request): View
    {
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:80'],
            'actor' => ['nullable', 'integer'],
        ]);

        return view('admin.logs.audit', [
            'logs' => AuditLog::query()->with('actor:id,name')
                ->when($filters['action'] ?? null, fn ($q, $a) => $q->where('action', 'like', addcslashes($a, '%_\\').'%'))
                ->when($filters['actor'] ?? null, fn ($q, $id) => $q->where('actor_id', $id))
                ->latest('id')->paginate(50)->withQueryString(),
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
            'filters' => $filters,
        ]);
    }

    public function logins(Request $request): View
    {
        $filters = $request->validate([
            'email' => ['nullable', 'string', 'max:255'],
            'ip' => ['nullable', 'string', 'max:45'],
            'result' => ['nullable', 'in:success,failed'],
        ]);

        $since = now()->subDay();

        return view('admin.logs.logins', [
            'attempts' => LoginAttempt::query()
                ->when($filters['email'] ?? null, fn ($q, $e) => $q->where('email', 'like', '%'.addcslashes(strtolower($e), '%_\\').'%'))
                ->when($filters['ip'] ?? null, fn ($q, $ip) => $q->where('ip', $ip))
                ->when(($filters['result'] ?? null) !== null, fn ($q) => $q->where('success', $filters['result'] === 'success'))
                ->latest('id')->paginate(50)->withQueryString(),
            'suspiciousIps' => LoginAttempt::query()->where('success', false)->where('created_at', '>=', $since)
                ->selectRaw('ip, COUNT(*) as failures, COUNT(DISTINCT email) as emails')->groupBy('ip')
                ->havingRaw('COUNT(*) >= ?', [self::SUSPICIOUS_FAILURES])->orderByDesc('failures')->limit(10)->get(),
            'suspiciousEmails' => LoginAttempt::query()->where('success', false)->where('created_at', '>=', $since)
                ->selectRaw('email, COUNT(*) as failures')->groupBy('email')
                ->havingRaw('COUNT(*) >= ?', [self::SUSPICIOUS_FAILURES])->orderByDesc('failures')->limit(10)->get(),
            'filters' => $filters,
        ]);
    }
}
