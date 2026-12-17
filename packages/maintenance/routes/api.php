<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Maintenance\Presentation\Http\Controllers\MaintenanceController;

Route::prefix('api/v1/maintenance')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:maintenance'])
    ->group(function (): void {
        Route::get('/overview', [MaintenanceController::class, 'overview']);
        Route::post('/equipment', [MaintenanceController::class, 'storeEquipment']);
        Route::post('/equipment/{id}/status', [MaintenanceController::class, 'setEquipmentStatus']);
        Route::post('/work-orders', [MaintenanceController::class, 'storeWorkOrder']);
        Route::post('/work-orders/{id}/status', [MaintenanceController::class, 'setWorkOrderStatus']);
    });
