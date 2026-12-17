<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Consultancy\Presentation\Http\Controllers\ConsultancyController;

Route::prefix('api/v1/consultancy')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:consultancy'])
    ->group(function (): void {
        Route::get('/overview', [ConsultancyController::class, 'overview']);
        Route::post('/engagements', [ConsultancyController::class, 'storeEngagement']);
        Route::post('/consultants', [ConsultancyController::class, 'storeConsultant']);
        Route::post('/consultants/{id}/allocation', [ConsultancyController::class, 'updateAllocation']);
        Route::post('/milestones', [ConsultancyController::class, 'storeMilestone']);
        Route::post('/milestones/{id}/status', [ConsultancyController::class, 'updateMilestoneStatus']);
        Route::post('/proposals', [ConsultancyController::class, 'storeProposal']);
        Route::post('/proposals/{id}/decide', [ConsultancyController::class, 'decideProposal']);
        Route::post('/disbursements', [ConsultancyController::class, 'storeDisbursement']);
        Route::post('/disbursements/{id}/invoice', [ConsultancyController::class, 'invoiceDisbursement']);
    });
