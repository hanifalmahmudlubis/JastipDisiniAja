<?php

use App\Exceptions\DomainRuleException;
use App\Http\Middleware\EnsureAdminTwoFactor;
use App\Http\Middleware\EnsureNotInMaintenance;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureRole::class,
            'admin.2fa' => EnsureAdminTwoFactor::class,
        ]);

        $middleware->web(append: [
            EnsureUserIsActive::class,
            EnsureNotInMaintenance::class,
        ]);

        // Webhook provider tidak membawa token CSRF; keasliannya diverifikasi lewat signature (PRD §5.13).
        $middleware->validateCsrfTokens(except: ['webhooks/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Aturan bisnis dilanggar → kembali ke halaman sebelumnya dengan pesan manusiawi (DESIGN.md §6).
        $exceptions->render(function (DomainRuleException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        });
    })->create();
