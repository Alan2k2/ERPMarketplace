<?php

use Illuminate\Support\Facades\Route;
use Nubicus\FieldService\Presentation\Http\Controllers\FieldServiceController;

Route::prefix('api/v1/fieldservice')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:fieldservice'])
    ->group(function (): void {
        Route::get('/overview', [FieldServiceController::class, 'overview']);
        Route::post('/dispatches', [FieldServiceController::class, 'storeDispatch']);
        Route::post('/dispatches/{id}/status', [FieldServiceController::class, 'updateDispatchStatus']);
        Route::post('/amcs', [FieldServiceController::class, 'storeAmc']);
        Route::post('/amcs/{id}/status', [FieldServiceController::class, 'updateAmcStatus']);
        Route::post('/parts', [FieldServiceController::class, 'storePartUsage']);
    });
