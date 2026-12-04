<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureAdminTwoFactor;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

/**
 * 2FA TOTP wajib untuk admin (PRD §5.12): setup (QR + konfirmasi), tantangan per sesi, recovery code.
 */
class TwoFactorController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function __construct(private TwoFactorAuthenticationProvider $provider, private AuditLogger $audit) {}

    public function setup(Request $request, EnableTwoFactorAuthentication $enable): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->two_factor_confirmed_at) {
            return redirect()->route('admin.dashboard');
        }

        $enable($user); // hanya membuat secret bila belum ada

        return view('admin.two-factor.setup', [
            'qrSvg' => $user->twoFactorQrCodeSvg(),
            'secret' => Fortify::currentEncrypter()->decrypt($user->two_factor_secret),
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->two_factor_confirmed_at !== null, 404);
        $data = $request->validate(['code' => ['required', 'digits:6']], [], ['code' => 'kode']);

        if (! $this->limited($request, fn () => $this->validCode($user, $data['code']))) {
            return back()->withErrors(['code' => 'Kode tidak cocok. Pastikan jam di HP sudah tepat lalu coba lagi.']);
        }

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->pass($request);
        $this->audit->log('admin.2fa_enabled', $user);

        return redirect()->route('admin.2fa.recovery')
            ->with('success', '2FA aktif. Simpan recovery code di tempat aman — dipakai bila HP hilang.');
    }

    public function challenge(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (! $user->two_factor_confirmed_at) {
            return redirect()->route('admin.2fa.setup');
        }

        return view('admin.two-factor.challenge');
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->two_factor_confirmed_at !== null, 404);
        $data = $request->validate([
            'code' => ['nullable', 'required_without:recovery_code', 'digits:6'],
            'recovery_code' => ['nullable', 'string', 'max:64'],
        ], [], ['code' => 'kode', 'recovery_code' => 'recovery code']);

        $ok = $this->limited($request, function () use ($user, $data) {
            if (! empty($data['code'])) {
                return $this->validCode($user, $data['code']);
            }

            $code = collect($user->recoveryCodes())->first(fn ($c) => hash_equals($c, trim((string) $data['recovery_code'])));
            if ($code) {
                $user->replaceRecoveryCode($code);
                $this->audit->log('admin.2fa_recovery_code_used', $user);
            }

            return (bool) $code;
        });

        if (! $ok) {
            $this->audit->log('admin.2fa_failed', $user);

            return back()->withErrors(['code' => 'Kode salah. Coba lagi.']);
        }

        $request->session()->regenerate();
        $this->pass($request);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function recovery(Request $request): View
    {
        return view('admin.two-factor.recovery', ['codes' => $request->user()->recoveryCodes()]);
    }

    public function regenerate(Request $request, GenerateNewRecoveryCodes $generate): RedirectResponse
    {
        $generate($request->user());
        $this->audit->log('admin.2fa_recovery_regenerated', $request->user());

        return back()->with('success', 'Recovery code baru dibuat. Kode lama tidak berlaku lagi.');
    }

    private function validCode($user, string $code): bool
    {
        return $this->provider->verify(Fortify::currentEncrypter()->decrypt($user->two_factor_secret), $code);
    }

    /** Maks 5 kode salah per menit per user, lalu harus menunggu. */
    private function limited(Request $request, \Closure $check): bool
    {
        $key = '2fa:'.$request->user()->id;
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            abort(429, 'Terlalu banyak percobaan. Tunggu '.RateLimiter::availableIn($key).' detik.');
        }

        if ($check()) {
            RateLimiter::clear($key);

            return true;
        }

        RateLimiter::hit($key, 60);

        return false;
    }

    private function pass(Request $request): void
    {
        $request->session()->put(EnsureAdminTwoFactor::SESSION_KEY, $request->user()->id);
    }
}
