<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Printing\Presentation\Http\Controllers\PrintingController;

Route::prefix('api/v1/printing')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:printing'])
    ->group(function (): void {
        Route::get('/overview', [PrintingController::class, 'overview']);
        Route::post('/estimates', [PrintingController::class, 'storeEstimate']);
        Route::post('/estimates/{id}/convert', [PrintingController::class, 'convertEstimateToJob']);
        Route::post('/jobs', [PrintingController::class, 'storeJob']);
        Route::post('/jobs/{id}/stage', [PrintingController::class, 'advanceJobStage']);
        Route::post('/proofs/{id}/status', [PrintingController::class, 'updateProofStatus']);
        Route::post('/substrates', [PrintingController::class, 'storeSubstrate']);
        Route::post('/substrates/{id}/consume', [PrintingController::class, 'consumeSubstrate']);
        Route::post('/substrates/{id}/restock', [PrintingController::class, 'restockSubstrate']);
        Route::post('/presses', [PrintingController::class, 'storePress']);
        Route::post('/presses/{id}/update', [PrintingController::class, 'updatePress']);
        Route::post('/dies', [PrintingController::class, 'storeDiePlate']);
        Route::post('/dies/{id}/mount', [PrintingController::class, 'toggleDieMount']);
        Route::post('/color-checks', [PrintingController::class, 'storeColorCheck']);
    });
