<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BarangController;
use App\Http\Controllers\Api\KategoriController;
use App\Http\Controllers\Api\TransaksiController;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('api')->group(function (): void {
    Route::get('/csrf-token', fn () => response()->json(['csrf_token' => csrf_token()]));
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('/auth/activate', [AuthController::class, 'activate'])->middleware('throttle:activation');

    Route::middleware(['auth', 'active.account'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);

        Route::get('/categories', [KategoriController::class, 'index']);
        Route::get('/items', [BarangController::class, 'index']);

        Route::middleware('role:ADMIN,MANAJER')->group(function (): void {
            Route::post('/categories', [KategoriController::class, 'store']);
            Route::put('/categories/{id}', [KategoriController::class, 'update'])->whereNumber('id');
            Route::post('/items', [BarangController::class, 'store']);
            Route::put('/items/{id}', [BarangController::class, 'update'])->whereNumber('id');
        });

        Route::post('/transactions', [TransaksiController::class, 'store'])
            ->middleware('role:ADMIN,PETUGAS,MANAJER');
    });
});
