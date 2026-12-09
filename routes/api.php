<?php

use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\TransactionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::apiResource('products', ProductController::class);

    Route::post('checkout', CheckoutController::class)->name('checkout.store');

    Route::apiResource('transactions', TransactionController::class)->only(['index', 'show']);
});
