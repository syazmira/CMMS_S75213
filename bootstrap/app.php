<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureUserRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );

        $middleware->alias([
            'active' => EnsureAccountIsActive::class,
            'role' => EnsureUserRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

$app->booted(function () use ($app): void {
    $configuredProxies = trim((string) $app->make('config')->get('app.trusted_proxies', '172.18.0.0/16'));

    if ($configuredProxies === '') {
        $trustedProxies = ['172.18.0.0/16'];
    } elseif ($configuredProxies === '*') {
        $trustedProxies = '*';
    } else {
        $trustedProxies = array_values(array_filter(
            array_map('trim', explode(',', $configuredProxies)),
            static fn (string $proxy): bool => $proxy !== '',
        ));

        if ($trustedProxies === [] || in_array('*', $trustedProxies, true)) {
            $trustedProxies = ['172.18.0.0/16'];
        }
    }

    TrustProxies::at($trustedProxies);
});

return $app;
