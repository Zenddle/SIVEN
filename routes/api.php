<?php

use App\Enums\UserRole;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\NaiveCheckoutController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\SaleController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Public: login
    Route::post('login', [AuthController::class, 'login'])->name('login');

    // Protected: authenticated users
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('me', [AuthController::class, 'me'])->name('me');

        // Kasir & Admin: products read, sales
        Route::middleware('role:'.UserRole::Kasir->value.','.UserRole::Admin->value)->group(function (): void {
            Route::get('products', [ProductController::class, 'index'])->name('products.index');
            Route::get('products/{product}', [ProductController::class, 'show'])->name('products.show');

            Route::post('sales', [SaleController::class, 'store'])->name('sales.store');
            Route::post('naive/sales', [NaiveCheckoutController::class, 'store'])->name('naive.sales.store');
            Route::get('sales', [SaleController::class, 'index'])->name('sales.index');
            Route::get('sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
        });

        // Admin only: products write, stock, online orders
        Route::middleware('role:'.UserRole::Admin->value)->group(function (): void {
            Route::post('products', [ProductController::class, 'store'])->name('products.store');
            Route::put('products/{product}', [ProductController::class, 'update'])->name('products.update');
            Route::patch('products/{product}/activate', [ProductController::class, 'activate'])->name('products.activate');
            Route::patch('products/{product}/deactivate', [ProductController::class, 'deactivate'])->name('products.deactivate');

            Route::post('products/{product}/stock-in', [ProductController::class, 'stockIn'])->name('products.stock-in');
            Route::post('products/{product}/stock-adjustments', [ProductController::class, 'adjustStock'])->name('products.adjust-stock');
            Route::get('products/{product}/stock-movements', [ProductController::class, 'stockMovements'])->name('products.stock-movements');

            Route::post('online-orders', [SaleController::class, 'storeOnline'])->name('online-orders.store');
        });
    });
});
