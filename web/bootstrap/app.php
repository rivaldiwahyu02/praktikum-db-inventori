<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureRole;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([__DIR__.'/../app/Console/Commands'])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'active.account' => EnsureActiveAccount::class,
            'role' => EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Illuminate\Validation\ValidationException $exception, Illuminate\Http\Request $request) {
            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => 'Data yang dikirim tidak valid.',
                'errors' => $exception->errors(),
            ], 422);
        });

        $exceptions->render(function (Illuminate\Auth\AuthenticationException $exception, Illuminate\Http\Request $request) {
            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }

            return response()->json(['message' => 'Autentikasi diperlukan.'], 401);
        });

        $exceptions->render(function (Illuminate\Auth\Access\AuthorizationException $exception, Illuminate\Http\Request $request) {
            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }

            return response()->json(['message' => 'Anda tidak memiliki izin untuk tindakan ini.'], 403);
        });

        $exceptions->render(function (Illuminate\Database\QueryException $exception, Illuminate\Http\Request $request) {
            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => 'Layanan data sedang tidak tersedia. Silakan coba kembali.',
            ], 503);
        });

        $exceptions->render(function (App\Exceptions\AuthenticationSchemaUnavailable $exception, Illuminate\Http\Request $request) {
            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }

            return response()->json(['message' => $exception->getMessage()], 503);
        });

        $exceptions->render(function (App\Exceptions\StockPostingDisabled $exception, Illuminate\Http\Request $request) {
            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }

            return response()->json(['message' => $exception->getMessage()], 503);
        });

        $exceptions->render(function (App\Exceptions\IdempotencyConflict $exception, Illuminate\Http\Request $request) {
            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }
            return response()->json(['message' => $exception->getMessage()], 409);
        });

        $exceptions->render(function (App\Exceptions\InventorySchemaUnavailable $exception, Illuminate\Http\Request $request) {
            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }
            return response()->json(['message' => $exception->getMessage()], 503);
        });
    })->create();
