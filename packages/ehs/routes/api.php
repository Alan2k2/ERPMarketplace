<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Ehs\Presentation\Http\Controllers\EhsController;

Route::prefix('api/v1/ehs')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:ehs'])
    ->group(function (): void {
        Route::get('/overview', [EhsController::class, 'overview']);
        Route::post('/incidents', [EhsController::class, 'storeIncident']);
        Route::post('/incidents/{id}/close', [EhsController::class, 'closeIncident']);
        Route::post('/emissions', [EhsController::class, 'storeEmission']);
    });
