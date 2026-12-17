<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Construction\Presentation\Http\Controllers\ConstructionController;

Route::prefix('api/v1/construction')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:construction'])
    ->group(function (): void {
        Route::get('/overview', [ConstructionController::class, 'overview']);
        Route::post('/sites', [ConstructionController::class, 'storeSite']);
        Route::post('/sites/{id}/progress', [ConstructionController::class, 'updateSiteProgress']);
        Route::post('/boq', [ConstructionController::class, 'storeBoqItem']);
        Route::post('/boq/{id}/actual', [ConstructionController::class, 'logBoqActual']);
        Route::post('/daily-logs', [ConstructionController::class, 'storeDailyLog']);
        Route::post('/rfis', [ConstructionController::class, 'storeRfi']);
        Route::post('/rfis/{id}/answer', [ConstructionController::class, 'answerRfi']);
        Route::post('/variation-orders', [ConstructionController::class, 'storeVariationOrder']);
        Route::post('/variation-orders/{id}/decide', [ConstructionController::class, 'decideVariationOrder']);
        Route::post('/material-requests', [ConstructionController::class, 'storeMaterialRequest']);
        Route::post('/material-requests/{id}/status', [ConstructionController::class, 'updateMaterialStatus']);
        Route::post('/snags', [ConstructionController::class, 'storeSnag']);
        Route::post('/snags/{id}/status', [ConstructionController::class, 'updateSnagStatus']);
    });
