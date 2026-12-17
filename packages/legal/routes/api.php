<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Legal\Presentation\Http\Controllers\LegalController;

Route::prefix('api/v1/legal')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:legal'])
    ->group(function (): void {
        Route::get('/overview', [LegalController::class, 'overview']);
        Route::post('/contracts', [LegalController::class, 'storeContract']);
        Route::post('/contracts/{id}/renew', [LegalController::class, 'renewContract']);
        Route::post('/contracts/{id}/expire', [LegalController::class, 'expireContract']);
        Route::post('/cases', [LegalController::class, 'storeCase']);
        Route::post('/cases/{id}/close', [LegalController::class, 'closeCase']);
    });
