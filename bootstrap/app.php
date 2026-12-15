<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'is_active' => \App\Http\Middleware\EnsureUserIsActive::class,
            'permission' => \App\Http\Middleware\CheckPermission::class,
            'role' => \App\Http\Middleware\CheckRole::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Guest ticket re-send is already guarded by a short-lived signed URL
        // plus throttle, so requiring a session CSRF token only breaks it
        // (419 after the session rotates). Exempt just that endpoint.
        // Same for the live voucher preview: public, read-only, throttled —
        // a stale page token must never block typing a code.
        // SSLCommerz redirects the customer back with a POST body and calls
        // the IPN server-to-server; neither carries our session token.
        $middleware->validateCsrfTokens(except: [
            'track-tickets/email/*',
            'browse/*/check-voucher',
            'payment/success',
            'payment/fail',
            'payment/cancel',
            'payment/ipn',
        ]);

        // Trust the proxy in front of the origin so requests arriving over
        // https (Cloudflare / the host's reverse proxy) are seen as secure.
        $middleware->trustProxies(
            at: env('TRUSTED_PROXIES', '*'),
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();