<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Qms\Presentation\Http\Controllers\QmsController;

Route::prefix('api/v1/qms')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:qms'])
    ->group(function (): void {
        Route::get('/ncrs', [QmsController::class, 'index']);
        Route::post('/ncrs', [QmsController::class, 'store']);
        Route::post('/ncrs/{id}/status', [QmsController::class, 'updateStatus']);

        Route::get('/audits', [QmsController::class, 'audits']);
        Route::post('/audits', [QmsController::class, 'storeAudit']);
        Route::post('/audits/{id}/complete', [QmsController::class, 'completeAudit']);
    });
