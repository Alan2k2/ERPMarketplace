<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Manufacturing\Presentation\Http\Controllers\ManufacturingController;

Route::prefix('api/v1/manufacturing')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:manufacturing'])
    ->group(function (): void {
        Route::get('/boms', [ManufacturingController::class, 'boms'])
            ->middleware('permission:manufacturing.view');
        Route::post('/boms', [ManufacturingController::class, 'storeBom'])
            ->middleware('permission:manufacturing.bom.manage');

        Route::get('/work-orders', [ManufacturingController::class, 'workOrders'])
            ->middleware('permission:manufacturing.view');
        Route::post('/work-orders', [ManufacturingController::class, 'storeWorkOrder'])
            ->middleware('permission:manufacturing.work_order.manage');
        Route::post('/work-orders/{id}/complete', [ManufacturingController::class, 'completeWorkOrder'])
            ->middleware('permission:manufacturing.work_order.manage');
        Route::get('/mrp-summary', [ManufacturingController::class, 'mrpSummary'])
            ->middleware('permission:manufacturing.view');
    });
