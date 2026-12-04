<?php

namespace App\Http\Middleware;

use App\Listeners\StampSessionLogin;
use App\Support\AccountStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * User yang di-suspend/ban saat sesinya masih aktif langsung di-logout pada request berikutnya.
 * Begitu juga sesi yang dihentikan admin lewat "paksa logout".
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $this->wasForcedOut($request, $user->force_logout_at?->getTimestamp())) {
            return $this->logout($request, 'Sesimu diakhiri oleh admin. Silakan masuk lagi.');
        }

        if ($user && ! $user->isActive()) {
            return $this->logout($request, AccountStatus::blockedMessage($user));
        }

        return $next($request);
    }

    /** Sesi yang login sebelum admin menekan "paksa logout" (sesi lama tanpa cap waktu juga ikut). */
    private function wasForcedOut(Request $request, ?int $forcedAt): bool
    {
        if ($forcedAt === null || ! $request->hasSession()) {
            return false;
        }

        return (int) $request->session()->get(StampSessionLogin::SESSION_KEY, 0) < $forcedAt;
    }

    private function logout(Request $request, string $message): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            abort(403, $message);
        }

        return redirect()->route('login')->with('error', $message);
    }
}
