<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Hospitality\Presentation\Http\Controllers\HospitalityController;

Route::prefix('api/v1/hospitality')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:hospitality'])
    ->group(function (): void {
        Route::get('/overview', [HospitalityController::class, 'overview']);
        Route::post('/rooms', [HospitalityController::class, 'storeRoom']);
        Route::post('/rooms/{id}/housekeeping', [HospitalityController::class, 'updateHousekeeping']);
        Route::post('/reservations', [HospitalityController::class, 'storeReservation']);
        Route::post('/reservations/{id}/status', [HospitalityController::class, 'updateReservationStatus']);
        Route::post('/folios', [HospitalityController::class, 'storeFolioCharge']);
        Route::post('/folios/{id}/settle', [HospitalityController::class, 'settleFolioCharge']);
    });
