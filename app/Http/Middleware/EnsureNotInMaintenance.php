<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mode maintenance dari panel admin (PRD §5.12). Admin tetap bisa memakai aplikasi;
 * halaman login/logout & webhook tetap terbuka supaya admin bisa masuk dan pembayaran tidak hilang.
 */
class EnsureNotInMaintenance
{
    private const ALWAYS_OPEN = ['login', 'logout', 'webhooks/*', 'admin/2fa/*', 'up'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! Setting::bool('maintenance_mode') || $request->user()?->isAdmin() || $request->is(...self::ALWAYS_OPEN)) {
            return $next($request);
        }

        return response()->view('errors.maintenance', [], 503, ['Retry-After' => '600']);
    }
}
