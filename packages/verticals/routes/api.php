<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Verticals\Presentation\Http\Controllers\VerticalsController;

Route::prefix('api/v1/verticals')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:verticals'])
    ->group(function (): void {
        Route::get('/bundles', [VerticalsController::class, 'bundles'])
            ->middleware('permission:verticals.view');
        Route::post('/bundles/{slug}/activate', [VerticalsController::class, 'activateBundle'])
            ->middleware('permission:verticals.bundle.activate');
        Route::get('/bundles/{slug}/records', [VerticalsController::class, 'records'])
            ->middleware('permission:verticals.view');
        Route::post('/bundles/{slug}/records', [VerticalsController::class, 'storeRecord'])
            ->middleware('permission:verticals.view');
        Route::post('/bundles/{slug}/records/{id}/status', [VerticalsController::class, 'updateRecordStatus'])
            ->middleware('permission:verticals.view');
        Route::post('/country-pack', [VerticalsController::class, 'setCountryPack'])
            ->middleware('permission:verticals.country_pack.manage');

        Route::get('/pos/sales', [VerticalsController::class, 'posSales'])
            ->middleware('permission:verticals.view');
        Route::get('/pos/z-report', [VerticalsController::class, 'posZReport'])
            ->middleware('permission:verticals.view');
        Route::post('/pos/sales', [VerticalsController::class, 'createPosSale'])
            ->middleware('permission:pos.sale.create');
    });
