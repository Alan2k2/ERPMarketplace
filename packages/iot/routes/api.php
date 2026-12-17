<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Iot\Presentation\Http\Controllers\IotController;

Route::prefix('api/v1/iot')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:iot'])
    ->group(function (): void {
        Route::get('/devices', [IotController::class, 'devices']);
        Route::post('/devices', [IotController::class, 'storeDevice']);
        Route::post('/devices/{id}/status', [IotController::class, 'updateDeviceStatus']);

        Route::get('/readings', [IotController::class, 'readings']);
        Route::post('/readings', [IotController::class, 'storeReading']);
        Route::post('/readings/{id}/resolve', [IotController::class, 'resolveAlert']);

        Route::get('/rules', [IotController::class, 'rules']);
        Route::post('/rules', [IotController::class, 'storeRule']);
        Route::post('/rules/{id}/toggle', [IotController::class, 'toggleRule']);
    });
