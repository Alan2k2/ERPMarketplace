<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Billing\Presentation\Http\Controllers\BillingController;

Route::prefix('api/v1/billing')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:billing'])
    ->group(function (): void {
        Route::get('/overview', [BillingController::class, 'overview']);
        Route::post('/plans', [BillingController::class, 'storePlan']);
        Route::post('/plans/{id}/toggle', [BillingController::class, 'togglePlan']);
        Route::post('/meters', [BillingController::class, 'storeMeter']);
        Route::post('/meters/invoice-all', [BillingController::class, 'invoiceAllMeters']);
        Route::post('/meters/{id}/invoice', [BillingController::class, 'invoiceMeter']);
    });
