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
        $middleware->api(prepend: [
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        ]);

        $middleware->alias([
            'verified' => \App\Http\Middleware\EnsureEmailIsVerified::class,
        ]);

        // --- THE FIX ---
        // This permanently prevents the 419 CSRF mismatch error on your Nuxt frontend
        // by trusting the Sanctum token and ignoring the cross-port CSRF cookie block.
        $middleware->validateCsrfTokens(except: [
            'api/*',
        ]);
        // ---------------
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();