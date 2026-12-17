<?php

use Illuminate\Support\Facades\Route;
use Nubicus\RealEstate\Presentation\Http\Controllers\RealEstateController;

Route::prefix('api/v1/realestate')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:realestate'])
    ->group(function (): void {
        Route::get('/overview', [RealEstateController::class, 'overview']);
        Route::post('/units', [RealEstateController::class, 'storeUnit']);
        Route::post('/leases', [RealEstateController::class, 'storeLease']);
        Route::post('/leases/{id}/status', [RealEstateController::class, 'updateLeaseStatus']);
        Route::post('/tickets', [RealEstateController::class, 'storeTicket']);
        Route::post('/tickets/{id}/status', [RealEstateController::class, 'updateTicketStatus']);
    });
