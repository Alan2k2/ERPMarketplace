<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Crm\Presentation\Http\Controllers\ContactController;
use Nubicus\Crm\Presentation\Http\Controllers\DealController;
use Nubicus\Crm\Presentation\Http\Controllers\LeadController;

Route::prefix('api/v1/crm')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:crm'])
    ->group(function (): void {
        Route::get('/contacts', [ContactController::class, 'index'])
            ->middleware('permission:crm.view');
        Route::post('/contacts', [ContactController::class, 'store'])
            ->middleware('permission:crm.contact.manage');

        Route::get('/leads', [LeadController::class, 'index'])
            ->middleware('permission:crm.view');
        Route::post('/leads', [LeadController::class, 'store'])
            ->middleware('permission:crm.lead.manage');
        Route::post('/leads/{id}/convert', [LeadController::class, 'convertToDeal'])
            ->middleware('permission:crm.deal.manage');

        Route::get('/deals', [DealController::class, 'index'])
            ->middleware('permission:crm.view');
        Route::post('/deals', [DealController::class, 'store'])
            ->middleware('permission:crm.deal.manage');
        Route::post('/deals/{id}/win', [DealController::class, 'win'])
            ->middleware('permission:crm.deal.manage');
        Route::post('/deals/{id}/stage', [DealController::class, 'updateStage'])
            ->middleware('permission:crm.deal.manage');

        // SRA.pdf Page 22 alias
        Route::get('/opportunities', [DealController::class, 'index'])
            ->middleware('permission:crm.view');
        Route::post('/opportunities', [DealController::class, 'store'])
            ->middleware('permission:crm.deal.manage');
    });
