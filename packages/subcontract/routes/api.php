<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Subcontract\Presentation\Http\Controllers\SubcontractController;

Route::prefix('api/v1/subcontract')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:subcontract'])
    ->group(function (): void {
        Route::get('/overview', [SubcontractController::class, 'overview']);
        Route::post('/subcontractors', [SubcontractController::class, 'storeSubcontractor']);
        Route::post('/subcontractors/{id}/status', [SubcontractController::class, 'toggleSubcontractorStatus']);
        Route::post('/ra-bills', [SubcontractController::class, 'storeRaBill']);
        Route::post('/ra-bills/{id}/status', [SubcontractController::class, 'updateRaBillStatus']);
        Route::post('/ra-bills/{id}/release-retention', [SubcontractController::class, 'releaseRetention']);
        Route::post('/equipment', [SubcontractController::class, 'storeEquipmentLog']);
        Route::post('/equipment/{id}/release', [SubcontractController::class, 'releaseEquipment']);
        Route::post('/muster-rolls', [SubcontractController::class, 'storeMusterRoll']);
    });
