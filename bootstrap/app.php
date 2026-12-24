<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\AntiSpamHoneypotMiddleware;
use App\Http\Middleware\CheckPermissionMiddleware;
use App\Http\Middleware\NormalizeMoneyInputsMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Http\Middleware\SetLocaleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = env('TRUSTED_PROXIES', '*');
        $middleware->trustProxies(
            at: $trustedProxies === '*'
                ? '*'
                : array_values(array_filter(array_map('trim', explode(',', (string) $trustedProxies)))),
        );
        $middleware->append(SecurityHeadersMiddleware::class);
        $middleware->web(append: [
            NormalizeMoneyInputsMiddleware::class,
            SetLocaleMiddleware::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'api/payments/sepay/webhook',
            'api/payments/momo/ipn',
        ]);

        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'antispam' => AntiSpamHoneypotMiddleware::class,
            'permission' => CheckPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
