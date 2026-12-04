<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pemakaian: ->middleware('role:seller') atau 'role:admin'.
 * `seller` hanya lolos bila profil penjual sudah disetujui admin; `buyer` hanya untuk role pembeli
 * (penjual & admin tidak memesan jastip). Beberapa role: 'role:buyer,seller'.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        foreach ($roles as $role) {
            // Role tak dikenal (salah ketik di route) → gagal tertutup (403), bukan 500.
            $allowed = match (UserRole::tryFrom($role)) {
                UserRole::Admin => $user->isAdmin(),
                UserRole::Seller => $user->isSeller(),
                UserRole::Buyer => $user->isBuyer(),
                null => false,
            };

            if ($allowed) {
                return $next($request);
            }
        }

        abort(403, 'Kamu tidak punya akses ke halaman ini.');
    }
}
