<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'kasir'])->group(function (): void {
    Route::view('/', 'pos')->name('pos');
});

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/api/dashboard', [AdminDashboardController::class, 'data'])->name('api.dashboard');

        Route::post('/api/products', [AdminProductController::class, 'store'])->name('api.products.store');
        Route::match(['put', 'patch'], '/api/products/{product}', [AdminProductController::class, 'update'])
            ->name('api.products.update');
        Route::delete('/api/products/{product}', [AdminProductController::class, 'destroy'])
            ->name('api.products.destroy');
        Route::post('/api/products/{product}/restock', [AdminProductController::class, 'restock'])
            ->name('api.products.restock');
    });
