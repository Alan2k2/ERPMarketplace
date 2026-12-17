<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Hrms\Presentation\Http\Controllers\AttendanceController;
use Nubicus\Hrms\Presentation\Http\Controllers\EmployeeController;
use Nubicus\Hrms\Presentation\Http\Controllers\LeaveController;
use Nubicus\Hrms\Presentation\Http\Controllers\PayrollController;

Route::prefix('api/v1/hrms')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:hrms'])
    ->group(function (): void {
        Route::get('/employees', [EmployeeController::class, 'index'])
            ->middleware('permission:hrms.view');
        Route::post('/employees', [EmployeeController::class, 'store'])
            ->middleware('permission:hrms.employee.manage');
        Route::post('/employees/{id}/exit', [EmployeeController::class, 'markExited'])
            ->middleware('permission:hrms.employee.manage');

        Route::get('/attendance', [AttendanceController::class, 'index'])
            ->middleware('permission:hrms.view');
        Route::post('/attendance', [AttendanceController::class, 'store'])
            ->middleware('permission:hrms.attendance.manage');

        Route::get('/leaves', [LeaveController::class, 'index'])
            ->middleware('permission:hrms.view');
        Route::post('/leaves', [LeaveController::class, 'store'])
            ->middleware('permission:hrms.leave.manage');
        Route::post('/leaves/{id}/decide', [LeaveController::class, 'decide'])
            ->middleware('permission:hrms.leave.manage');

        Route::get('/payroll/runs', [PayrollController::class, 'index'])
            ->middleware('permission:hrms.view');
        Route::post('/payroll/runs', [PayrollController::class, 'store'])
            ->middleware('permission:hrms.payroll.run');
        Route::post('/payroll/runs/{id}/approve', [PayrollController::class, 'approve'])
            ->middleware('permission:hrms.payroll.approve');
        Route::get('/payroll/runs/{id}/lines', [PayrollController::class, 'lines'])
            ->middleware('permission:hrms.view');
    });
