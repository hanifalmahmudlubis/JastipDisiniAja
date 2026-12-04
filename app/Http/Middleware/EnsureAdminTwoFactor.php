<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 2FA wajib untuk admin (PRD §5.12). Admin yang belum mengaktifkan 2FA diarahkan ke halaman setup;
 * yang sudah aktif harus lolos tantangan kode sekali per sesi login.
 */
class EnsureAdminTwoFactor
{
    public const SESSION_KEY = 'admin_2fa_passed';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAdmin()) {
            return $next($request);
        }

        if (! $user->two_factor_confirmed_at) {
            return redirect()->route('admin.2fa.setup');
        }

        if ($request->session()->get(self::SESSION_KEY) !== $user->id) {
            if ($request->isMethod('GET')) {
                $request->session()->put('url.intended', $request->fullUrl());
            }

            return redirect()->route('admin.2fa.challenge');
        }

        return $next($request);
    }
}
