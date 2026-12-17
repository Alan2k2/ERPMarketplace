<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Healthcare\Presentation\Http\Controllers\HealthcareController;

Route::prefix('api/v1/healthcare')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:healthcare'])
    ->group(function (): void {
        Route::get('/overview', [HealthcareController::class, 'overview']);
        Route::post('/patients', [HealthcareController::class, 'storePatient']);
        Route::post('/appointments', [HealthcareController::class, 'storeAppointment']);
        Route::post('/appointments/{id}/status', [HealthcareController::class, 'updateAppointmentStatus']);
        Route::post('/prescriptions', [HealthcareController::class, 'storePrescription']);
        Route::post('/prescriptions/{id}/dispense', [HealthcareController::class, 'dispensePrescription']);
        Route::post('/labs', [HealthcareController::class, 'storeLabOrder']);
        Route::post('/labs/{id}/result', [HealthcareController::class, 'recordLabResult']);
    });
