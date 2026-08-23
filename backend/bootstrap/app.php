<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Laravel registers `redirectGuestsTo(route('login'))` by default, but
        // this app has no `login` route — Filament's is namespaced. Without
        // this, any unauthenticated request that does not announce itself as
        // JSON dies with "Route [login] not defined" (a 500) instead of a 401.
        $middleware->redirectGuestsTo(fn (Request $request): ?string => $request->is('api/*')
            ? null
            : route('filament.admin.auth.login'));

        // Sanctum ships these but registers no aliases, and the preview route
        // needs `abilities:` to hold a frontend token to previewing only.
        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
