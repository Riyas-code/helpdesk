<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;


return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'token.can'  => \App\Http\Middleware\EnsureTokenCan::class,
            'intake.key' => \App\Http\Middleware\AuthenticateIntakeKey::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // API clients get JSON errors even when they forget the Accept header.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson()
        );

        // Never leak "No query results for model [App\Models\Ticket]".
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() === 404 && ($request->is('api/*') || $request->expectsJson())) {
                return response()->json(['message' => 'Resource not found.'], 404);
            }
        });
    })->create();
