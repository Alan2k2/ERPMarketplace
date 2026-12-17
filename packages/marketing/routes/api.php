<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Marketing\Presentation\Http\Controllers\MarketingController;

Route::prefix('api/v1/marketing')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:marketing'])
    ->group(function (): void {
        Route::get('/overview', [MarketingController::class, 'overview']);
        Route::post('/campaigns', [MarketingController::class, 'storeCampaign']);
        Route::post('/campaigns/{id}/lead', [MarketingController::class, 'addCampaignLead']);
        Route::post('/campaigns/{id}/complete', [MarketingController::class, 'completeCampaign']);
        Route::post('/surveys', [MarketingController::class, 'storeSurvey']);
    });
