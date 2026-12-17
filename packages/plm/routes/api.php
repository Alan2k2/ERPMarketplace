<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Plm\Presentation\Http\Controllers\PlmController;

Route::prefix('api/v1/plm')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:plm'])
    ->group(function (): void {
        Route::get('/overview', [PlmController::class, 'overview']);
        Route::post('/products', [PlmController::class, 'storeProduct']);
        Route::post('/products/{id}/stage', [PlmController::class, 'advanceStage']);
        Route::post('/products/{id}/bump-revision', [PlmController::class, 'bumpRevision']);
        Route::post('/ecos', [PlmController::class, 'storeEco']);
        Route::post('/ecos/{id}/status', [PlmController::class, 'setEcoStatus']);
    });
