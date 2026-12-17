<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Dms\Presentation\Http\Controllers\DmsController;

Route::prefix('api/v1/dms')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:dms'])
    ->group(function (): void {
        Route::get('/documents', [DmsController::class, 'index']);
        Route::post('/documents', [DmsController::class, 'store']);
        Route::post('/documents/{id}/sign', [DmsController::class, 'sign']);
        Route::post('/documents/{id}/version', [DmsController::class, 'bumpVersion']);
    });
