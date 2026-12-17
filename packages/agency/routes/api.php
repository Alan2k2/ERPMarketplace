<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Agency\Presentation\Http\Controllers\AgencyController;

Route::prefix('api/v1/agency')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:agency'])
    ->group(function (): void {
        Route::get('/overview', [AgencyController::class, 'overview']);
        Route::post('/brand-kits', [AgencyController::class, 'storeBrandKit']);
        Route::post('/brand-kits/{id}/version', [AgencyController::class, 'bumpBrandVersion']);
        Route::post('/content', [AgencyController::class, 'storeContent']);
        Route::post('/content/{id}/status', [AgencyController::class, 'updateContentStatus']);
        Route::post('/ads', [AgencyController::class, 'storeAdCampaign']);
        Route::post('/ads/{id}/conversion', [AgencyController::class, 'logAdConversion']);
        Route::post('/ads/{id}/toggle', [AgencyController::class, 'toggleAdStatus']);
        Route::post('/seo', [AgencyController::class, 'storeSeoKeyword']);
        Route::post('/seo/{id}/rank', [AgencyController::class, 'updateSeoRank']);
        Route::post('/influencers', [AgencyController::class, 'storeInfluencer']);
        Route::post('/influencers/{id}/status', [AgencyController::class, 'updateInfluencerStatus']);
        Route::post('/retainers', [AgencyController::class, 'storeRetainer']);
        Route::post('/retainers/{id}/hours', [AgencyController::class, 'logRetainerHours']);
        Route::post('/briefs', [AgencyController::class, 'storeBrief']);
        Route::post('/briefs/{id}/update', [AgencyController::class, 'updateBrief']);
    });
