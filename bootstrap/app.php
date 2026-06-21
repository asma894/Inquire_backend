<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        // Render (and most PaaS) sit behind a load balancer that terminates
        // TLS. Trust it so X-Forwarded-Proto/For are honoured (correct https
        // scheme + real client IPs).
        $middleware->trustProxies(at: '*');

        // Pusher-js POSTs to this endpoint without a CSRF token; auth guard
        // still protects it — CSRF is redundant here.
        $middleware->validateCsrfTokens(except: ['broadcasting/auth']);

        // ── Web middleware aliases ─────────────────────────────────────────────
        $middleware->alias([
            'approved' => \App\Http\Middleware\EnsureUserIsApproved::class,
            'superadmin' => \App\Http\Middleware\EnsureUserIsSuperAdmin::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);

        // ── API middleware ────────────────────────────────────────────────────
        // Update last_active_at on every authenticated API request
        $middleware->appendToGroup('api', [
            \App\Http\Middleware\UpdateLastActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
