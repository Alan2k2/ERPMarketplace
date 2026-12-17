<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Risk\Presentation\Http\Controllers\RiskController;

Route::prefix('api/v1/risk')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:risk'])
    ->group(function (): void {
        Route::get('/overview', [RiskController::class, 'overview']);
        Route::post('/risks', [RiskController::class, 'storeRisk']);
        Route::post('/risks/{id}/status', [RiskController::class, 'setRiskStatus']);
        Route::post('/controls', [RiskController::class, 'storeControl']);
        Route::post('/controls/{id}/effectiveness', [RiskController::class, 'setControlEffectiveness']);
    });
