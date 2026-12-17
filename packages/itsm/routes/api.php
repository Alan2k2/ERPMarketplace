<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Itsm\Presentation\Http\Controllers\ItsmController;

Route::prefix('api/v1/itsm')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:itsm'])
    ->group(function (): void {
        Route::get('/overview', [ItsmController::class, 'overview']);
        Route::post('/changes', [ItsmController::class, 'storeChange']);
        Route::post('/changes/{id}/status', [ItsmController::class, 'updateChangeStatus']);
        Route::post('/cmdb', [ItsmController::class, 'storeCmdb']);
        Route::post('/cmdb/{id}/retire', [ItsmController::class, 'retireCmdb']);
    });
