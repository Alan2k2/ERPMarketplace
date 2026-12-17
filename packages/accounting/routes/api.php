<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Accounting\Presentation\Http\Controllers\AccountController;
use Nubicus\Accounting\Presentation\Http\Controllers\InvoiceController;
use Nubicus\Accounting\Presentation\Http\Controllers\JournalController;
use Nubicus\Accounting\Presentation\Http\Controllers\ReportController;

Route::prefix('api/v1/accounting')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:accounting'])
    ->group(function (): void {
        Route::get('/accounts', [AccountController::class, 'index'])
            ->middleware('permission:accounting.view');
        Route::post('/accounts', [AccountController::class, 'store'])
            ->middleware('permission:accounting.account.manage');

        Route::get('/journals', [JournalController::class, 'index'])
            ->middleware('permission:accounting.view');
        Route::post('/journals', [JournalController::class, 'store'])
            ->middleware('permission:accounting.journal.post');
        Route::post('/journals/{id}/reverse', [JournalController::class, 'reverse'])
            ->middleware('permission:accounting.journal.post');
        Route::match(['put', 'patch', 'delete'], '/journals/{id}', [JournalController::class, 'immutableError'])
            ->middleware('permission:accounting.journal.post');

        Route::get('/invoices', [InvoiceController::class, 'index'])
            ->middleware('permission:accounting.view');
        Route::post('/invoices', [InvoiceController::class, 'store'])
            ->middleware('permission:accounting.journal.post');
        Route::post('/invoices/{id}/pay', [InvoiceController::class, 'markPaid'])
            ->middleware('permission:accounting.journal.post');

        Route::get('/reports/trial-balance', [ReportController::class, 'trialBalance'])
            ->middleware('permission:accounting.report.view');
        Route::get('/reports/financial-statements', [ReportController::class, 'financialStatements'])
            ->middleware('permission:accounting.report.view');
        Route::get('/reports/aging', [ReportController::class, 'aging'])
            ->middleware('permission:accounting.report.view');
    });
