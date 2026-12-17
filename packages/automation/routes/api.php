<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Automation\Presentation\Http\Controllers\AutomationController;

Route::prefix('api/v1/automation')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:automation'])
    ->group(function (): void {
        Route::get('/overview', [AutomationController::class, 'overview']);
        Route::post('/webhooks', [AutomationController::class, 'storeWebhook']);
        Route::post('/rules', [AutomationController::class, 'storeRule']);
        Route::post('/rules/{id}/toggle', [AutomationController::class, 'toggleRule']);
        Route::post('/ai/query', [AutomationController::class, 'aiQuery']);
    });
