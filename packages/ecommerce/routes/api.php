<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Ecommerce\Presentation\Http\Controllers\EcommerceController;

Route::prefix('api/v1/ecommerce')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:ecommerce'])
    ->group(function (): void {
        Route::get('/overview', [EcommerceController::class, 'overview']);
        Route::post('/orders', [EcommerceController::class, 'storeOrder']);
        Route::post('/orders/{id}/status', [EcommerceController::class, 'updateOrderStatus']);
        Route::post('/subscriptions', [EcommerceController::class, 'storeSubscription']);
        Route::post('/subscriptions/{id}/cancel', [EcommerceController::class, 'cancelSubscription']);
        Route::post('/coupons', [EcommerceController::class, 'storeCoupon']);
        Route::post('/coupons/{id}/redeem', [EcommerceController::class, 'redeemCoupon']);
    });
