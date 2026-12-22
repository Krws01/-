<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\RequireHttps;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', '')),
        )));
        if (in_array('*', $trustedProxies, true)) {
            throw new \RuntimeException('TRUSTED_PROXIES must list exact proxy IPs or CIDRs; wildcard trust is not allowed.');
        }
        $trustedHosts = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_HOSTS', '')),
        )));

        $middleware->trustProxies(at: $trustedProxies ?: null);
        $middleware->trustHosts(
            at: $trustedHosts
                ? array_map(fn ($host) => '^'.preg_quote($host, '/').'$', $trustedHosts)
                : null,
            subdomains: false,
        );
        $middleware->append([SecurityHeaders::class, RequireHttps::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
