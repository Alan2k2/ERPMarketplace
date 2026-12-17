<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Support\Presentation\Http\Controllers\SupportController;

Route::prefix('api/v1/support')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:support'])
    ->group(function (): void {
        Route::get('/overview', [SupportController::class, 'overview']);
        Route::post('/accounts', [SupportController::class, 'storeAccount']);
        Route::post('/accounts/{id}/health', [SupportController::class, 'updateHealth']);
        Route::post('/warranties', [SupportController::class, 'storeWarranty']);
        Route::post('/warranties/{id}/status', [SupportController::class, 'setWarrantyStatus']);
    });
