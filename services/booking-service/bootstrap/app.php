<?php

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
        $middleware->validateCsrfTokens(except: ['auth/handoff']);
        $middleware->web(append: [\App\Http\Middleware\SetLocale::class]);
        $middleware->encryptCookies(except: ['atelier_locale']);
        $middleware->alias([
            'auth.client' => \App\Http\Middleware\AuthenticateClient::class,
            'auth.role' => \App\Http\Middleware\AuthenticateRole::class,
            'remote.auth' => \App\Http\Middleware\RemoteAuth::class,
            'web.guard' => \App\Http\Middleware\WebGuard::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
