<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Education\Presentation\Http\Controllers\EducationController;

Route::prefix('api/v1/education')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:education'])
    ->group(function (): void {
        Route::get('/overview', [EducationController::class, 'overview']);
        Route::post('/students', [EducationController::class, 'storeStudent']);
        Route::post('/courses', [EducationController::class, 'storeCourse']);
        Route::post('/courses/{id}/enroll', [EducationController::class, 'enrollCourse']);
        Route::post('/fees', [EducationController::class, 'storeFee']);
        Route::post('/fees/{id}/pay', [EducationController::class, 'payFee']);
        Route::post('/exams', [EducationController::class, 'storeExam']);
    });
