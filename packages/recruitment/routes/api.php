<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Recruitment\Presentation\Http\Controllers\RecruitmentController;

Route::prefix('api/v1/recruitment')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:recruitment'])
    ->group(function (): void {
        Route::get('/overview', [RecruitmentController::class, 'overview']);
        Route::post('/vacancies', [RecruitmentController::class, 'storeVacancy']);
        Route::post('/applicants', [RecruitmentController::class, 'storeApplicant']);
        Route::post('/applicants/{id}/stage', [RecruitmentController::class, 'advanceApplicant']);
        Route::post('/courses', [RecruitmentController::class, 'storeCourse']);
        Route::post('/courses/{id}/enroll', [RecruitmentController::class, 'enrollCourse']);
    });
