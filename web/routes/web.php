<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BarangController;
use App\Http\Controllers\Api\KategoriController;
use App\Http\Controllers\Api\TransaksiController;
use App\Http\Controllers\Api\StockReconciliationController;

Route::get('/', fn () => Auth::check() ? redirect()->route('app.section', 'dashboard') : redirect()->route('login'));
Route::view('/login', 'auth.login')->middleware('guest')->name('login');
Route::view('/activate', 'auth.login')->name('activate');

Route::middleware(['auth', 'active.account'])->group(function (): void {
    Route::get('/app/{section?}', function (?string $section = 'dashboard') {
        $sections = ['dashboard', 'barang', 'kategori', 'transaksi', 'stock-opname', 'rekonsiliasi', 'laporan', 'pengguna', 'pengaturan'];
        abort_unless(in_array($section, $sections, true), 404);
        if ($section === 'rekonsiliasi') {
            abort_unless(in_array(auth()->user()->role, ['ADMIN', 'MANAJER'], true), 403);
        }

        return view('inventory.app', ['section' => $section]);
    })->name('app.section');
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
        Route::get('/transactions', [TransaksiController::class, 'index']);
        Route::get('/transactions/{id}', [TransaksiController::class, 'show'])->whereNumber('id');
        Route::get('/stock/reconciliation', StockReconciliationController::class)->middleware('role:ADMIN,MANAJER');

        Route::middleware('role:ADMIN,MANAJER')->group(function (): void {
            Route::post('/categories', [KategoriController::class, 'store']);
            Route::put('/categories/{id}', [KategoriController::class, 'update'])->whereNumber('id');
            Route::delete('/categories/{id}', [KategoriController::class, 'destroy'])->whereNumber('id');
            Route::post('/items', [BarangController::class, 'store']);
            Route::put('/items/{id}', [BarangController::class, 'update'])->whereNumber('id');
            Route::delete('/items/{id}', [BarangController::class, 'destroy'])->whereNumber('id');
        });

        Route::post('/transactions', [TransaksiController::class, 'store'])
            ->middleware('role:ADMIN,PETUGAS,MANAJER');
        Route::post('/stocktakes/start', [TransaksiController::class, 'startStocktake'])->middleware('role:ADMIN,PETUGAS,MANAJER');
        Route::put('/stocktakes/{id}/counts', [TransaksiController::class, 'submitStocktakeCounts'])->whereNumber('id')->middleware('role:ADMIN,PETUGAS,MANAJER');
        Route::post('/transactions/{id}/post', [TransaksiController::class, 'post'])->whereNumber('id')->middleware('role:ADMIN,PETUGAS,MANAJER');
        Route::post('/transactions/{id}/cancel-draft', [TransaksiController::class, 'cancelDraft'])->whereNumber('id')->middleware('role:ADMIN,PETUGAS,MANAJER');
    });
});
