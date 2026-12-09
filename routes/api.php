<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\TransactionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Public auth endpoints
    Route::post('login', [AuthController::class, 'login'])->name('login');

    // Protected auth endpoints
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('me', [AuthController::class, 'me'])->name('me');
    });

    Route::apiResource('products', ProductController::class);

    Route::post('checkout', CheckoutController::class)->name('checkout.store');

    Route::apiResource('transactions', TransactionController::class)->only(['index', 'show']);
});
