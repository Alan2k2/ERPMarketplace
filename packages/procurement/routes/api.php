<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Procurement\Presentation\Http\Controllers\ProcurementController;

Route::prefix('api/v1/procurement')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:procurement'])
    ->group(function (): void {
        Route::get('/overview', [ProcurementController::class, 'overview']);
        Route::post('/suppliers', [ProcurementController::class, 'storeSupplier']);
        Route::post('/suppliers/{id}/status', [ProcurementController::class, 'toggleSupplierStatus']);
        Route::post('/requisitions', [ProcurementController::class, 'storeRequisition']);
        Route::post('/requisitions/{id}/decide', [ProcurementController::class, 'decideRequisition']);
        Route::post('/rfqs', [ProcurementController::class, 'storeRfq']);
        Route::post('/rfqs/{id}/award', [ProcurementController::class, 'awardRfq']);
    });
