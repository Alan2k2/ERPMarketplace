<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Projects\Presentation\Http\Controllers\ProjectsController;

Route::prefix('api/v1/projects')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:projects'])
    ->group(function (): void {
        Route::get('/list', [ProjectsController::class, 'projects'])
            ->middleware('permission:projects.view');
        Route::post('/list', [ProjectsController::class, 'storeProject'])
            ->middleware('permission:projects.manage');
        Route::post('/list/{id}/status', [ProjectsController::class, 'updateProjectStatus'])
            ->middleware('permission:projects.manage');
        Route::get('/profitability', [ProjectsController::class, 'profitability'])
            ->middleware('permission:projects.view');

        Route::get('/timesheets', [ProjectsController::class, 'timesheets'])
            ->middleware('permission:projects.view');
        Route::post('/timesheets', [ProjectsController::class, 'storeTimesheet'])
            ->middleware('permission:projects.manage');
        Route::post('/timesheets/{id}/approve', [ProjectsController::class, 'approveTimesheet'])
            ->middleware('permission:projects.timesheet.approve');

        Route::get('/tickets', [ProjectsController::class, 'tickets'])
            ->middleware('permission:projects.view');
        Route::post('/tickets', [ProjectsController::class, 'storeTicket'])
            ->middleware('permission:projects.ticket.manage');
        Route::post('/tickets/{id}/resolve', [ProjectsController::class, 'resolveTicket'])
            ->middleware('permission:projects.ticket.manage');
    });
