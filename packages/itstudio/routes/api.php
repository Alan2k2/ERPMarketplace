<?php

use Illuminate\Support\Facades\Route;
use Nubicus\ItStudio\Presentation\Http\Controllers\ItStudioController;

Route::prefix('api/v1/itstudio')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:itstudio'])
    ->group(function (): void {
        Route::get('/overview', [ItStudioController::class, 'overview']);
        Route::post('/sprints', [ItStudioController::class, 'storeSprint']);
        Route::post('/sprints/{id}/update', [ItStudioController::class, 'updateSprint']);
        Route::post('/bugs', [ItStudioController::class, 'storeBug']);
        Route::post('/bugs/{id}/status', [ItStudioController::class, 'updateBugStatus']);
        Route::post('/releases', [ItStudioController::class, 'storeRelease']);
        Route::post('/releases/{id}/status', [ItStudioController::class, 'updateReleaseStatus']);
        Route::post('/security', [ItStudioController::class, 'storeSecurityFinding']);
        Route::post('/security/{id}/status', [ItStudioController::class, 'updateSecurityStatus']);
        Route::post('/domains', [ItStudioController::class, 'storeDomain']);
        Route::post('/domains/{id}/renew', [ItStudioController::class, 'renewDomain']);
        Route::post('/pipelines', [ItStudioController::class, 'storePipeline']);
        Route::post('/pipelines/{id}/trigger', [ItStudioController::class, 'triggerPipeline']);
        Route::post('/cloud', [ItStudioController::class, 'storeCloudResource']);
        Route::post('/cloud/{id}/toggle', [ItStudioController::class, 'toggleCloudStatus']);
        Route::post('/soc', [ItStudioController::class, 'storeSocIncident']);
        Route::post('/soc/{id}/status', [ItStudioController::class, 'updateSocStatus']);
        Route::post('/slas', [ItStudioController::class, 'storeSla']);
    });
