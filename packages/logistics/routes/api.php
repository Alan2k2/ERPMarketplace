<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Logistics\Presentation\Http\Controllers\LogisticsController;

Route::prefix('api/v1/logistics')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:logistics'])
    ->group(function (): void {
        Route::get('/overview', [LogisticsController::class, 'overview']);
        Route::post('/vehicles', [LogisticsController::class, 'storeVehicle']);
        Route::post('/vehicles/{id}/status', [LogisticsController::class, 'updateVehicleStatus']);
        Route::post('/shipments', [LogisticsController::class, 'storeShipment']);
        Route::post('/shipments/{id}/status', [LogisticsController::class, 'updateShipmentStatus']);
    });
