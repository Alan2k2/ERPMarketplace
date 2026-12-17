<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Facility\Presentation\Http\Controllers\FacilityController;

Route::prefix('api/v1/facility')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:facility'])
    ->group(function (): void {
        Route::get('/overview', [FacilityController::class, 'overview']);
        Route::post('/visitors', [FacilityController::class, 'checkInVisitor']);
        Route::post('/visitors/{id}/checkout', [FacilityController::class, 'checkOutVisitor']);
        Route::post('/bookings', [FacilityController::class, 'storeBooking']);
        Route::delete('/bookings/{id}', [FacilityController::class, 'cancelBooking']);
    });
