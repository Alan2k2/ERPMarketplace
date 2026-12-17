<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Travel\Presentation\Http\Controllers\TravelController;

Route::prefix('api/v1/travel')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:travel'])
    ->group(function (): void {
        Route::get('/overview', [TravelController::class, 'overview']);
        Route::post('/trips', [TravelController::class, 'storeTrip']);
        Route::post('/trips/{id}/decide', [TravelController::class, 'decideTrip']);
        Route::post('/per-diems', [TravelController::class, 'storePerDiem']);
    });
